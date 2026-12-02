<?php
/**
 * NYMIA THEME - MAIN FUNCTIONS FILE
 * ===================================
 * This file contains all the core theme functionality including:
 * - Theme setup and configuration
 * - Custom post/page creation
 * - User authentication handlers
 * - AJAX endpoints for file uploads
 * - Profile management
 * - Dashboard data management
 * 
 * @package Nymia
 * @version 4.3.8
 */

// ==========================================
// SECURITY: Prevent direct file access
// ==========================================
if (!defined('ABSPATH')) {
    exit;
}

if (!defined('NYMIA_THEME_VERSION')) {
    define('NYMIA_THEME_VERSION', '4.3.8');
}

/**
 * RESTRICT WORDPRESS ADMIN BAR
 * ----------------------------
 * Only Administrators and Super Admins can see the WordPress Admin Bar when logged in.
 * Completely hidden for all other users (clients, sales reps, subscribers, etc.).
 * Hooks into: show_admin_bar, after_setup_theme
 */
function nymia_restrict_admin_bar($show) {
    if (!is_user_logged_in()) {
        return false;
    }
    // Only administrators and Super Admins can view the WordPress Admin Bar
    if (current_user_can('administrator') || is_super_admin()) {
        return true;
    }
    return false;
}
add_filter('show_admin_bar', 'nymia_restrict_admin_bar', 9999);

add_action('after_setup_theme', function() {
    if (is_user_logged_in() && !current_user_can('administrator') && !is_super_admin()) {
        show_admin_bar(false);
    }
});

/**
 * RESTRICT WP-ADMIN BACKEND ACCESS FOR NON-ADMINS
 * -----------------------------------------------
 * Normal users (clients, sales reps, subscribers) attempting to access /wp-admin/
 * are redirected to their appropriate frontend portal.
 */
add_action('admin_init', function() {
    if (wp_doing_ajax() || (defined('DOING_CRON') && DOING_CRON)) {
        return;
    }
    if (is_user_logged_in() && !current_user_can('administrator') && !is_super_admin()) {
        $user_id = get_current_user_id();
        $role = class_exists('Nymia_Marketplace_RBAC') ? Nymia_Marketplace_RBAC::get_primary_role($user_id) : '';
        if ($role === 'sales_rep') {
            wp_redirect(home_url('/rep-dashboard'));
            exit;
        } elseif ($role === 'client') {
            wp_redirect(home_url('/client-portal'));
            exit;
        } else {
            wp_redirect(home_url('/'));
            exit;
        }
    }
});

/**
 * BODY CLASS ENHANCEMENT FOR ROLE ISOLATION
 */
add_filter('body_class', function($classes) {
    if (is_user_logged_in()) {
        if (current_user_can('administrator') || is_super_admin()) {
            $classes[] = 'logged-in-admin';
        } else {
            $classes[] = 'logged-in-non-admin';
            $classes[] = 'hide-wp-admin-bar';
        }
    }
    return $classes;
});

/**
 * THEME SETUP FUNCTION
 * --------------------
 * Sets up theme support, navigation menus, and creates initial pages.
 * Hooks into: after_setup_theme
 */
function nymia_theme_setup() {
    // ENABLE THEME FEATURES
    add_theme_support('title-tag');                    // WordPress manages document title
    add_theme_support('post-thumbnails');              // Enable featured images
    add_theme_support('custom-logo', array(
        'height'      => 80,
        'width'       => 240,
        'flex-height' => true,
        'flex-width'  => true,
    ));
    add_theme_support('html5', array(
        'search-form',                                  // HTML5 search form markup
        'comment-form',                                 // HTML5 comment form markup
        'comment-list',                                 // HTML5 comment list markup
        'gallery',                                      // HTML5 gallery markup
        'caption',                                      // HTML5 caption markup
    ));
    
    // REGISTER NAVIGATION MENUS
    register_nav_menus(array(
        'primary'           => __('Primary Menu', 'nymia'),       // Main site navigation
        'sidebar'           => __('Sidebar Menu', 'nymia'),       // Sidebar navigation
        'footer-categories' => __('Footer Categories Menu', 'nymia'),
        'footer-support'    => __('Footer Support Menu', 'nymia'),
    ));
    
    // CREATE ESSENTIAL PAGES ON THEME ACTIVATION
    nymia_create_dashboard_page();
} // END: nymia_theme_setup()
add_action('after_setup_theme', 'nymia_theme_setup');

/**
 * Register lightweight social posts for community feed.
 */
function nymia_register_social_post_type() {
    $labels = array(
        'name' => __('Social Posts', 'nymia'),
        'singular_name' => __('Social Post', 'nymia'),
    );

    register_post_type('nymia_social_post', array(
        'labels' => $labels,
        'public' => false,
        'show_ui' => false,
        'supports' => array('title', 'editor', 'author', 'thumbnail'),
    ));
}
add_action('init', 'nymia_register_social_post_type');

/**
 * CREATE ESSENTIAL PAGES
 * ----------------------
 * Creates all required theme pages on activation:
 * - Dashboard
 * - Live Audio
 * - Audio Library
 * - Single Audio
 * - Ebook Library
 * - Single Ebook
 * - Profile
 * - Policies
 * - Earnings
 * - Create
 * - Email Verification
 */
function nymia_create_dashboard_page() {
    // ========================================
    // CREATE DASHBOARD PAGE
    // ========================================
    $dashboard_page = get_page_by_path('dashboard');
    
    if (!$dashboard_page) {
        $page_data = array(
            'post_title'    => 'Dashboard',
            'post_content'  => 'Welcome to your Aanur Dashboard. Manage your orders, browse creative services, and collaborate.',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_name'     => 'dashboard',
            'post_author'   => 1,
        );
        
        $page_id = wp_insert_post($page_data);
        
        // SET DASHBOARD AS FRONT PAGE (if no front page is set)
        if ($page_id && !get_option('page_on_front')) {
            update_option('show_on_front', 'page');
            update_option('page_on_front', $page_id);
        }
    }
    
    // ========================================
    // CREATE LIVE AUDIO STREAMING PAGE
    // ========================================
    $live_audio_page = get_page_by_path('live-audio');
    
    if (!$live_audio_page) {
        $live_audio_data = array(
            'post_title'    => 'Live Audio Streaming',
            'post_content'  => 'Live Audio Streaming page with interactive features.',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_name'     => 'live-audio',
            'post_author'   => 1,
        );
        
        wp_insert_post($live_audio_data);
    }
    
if (!function_exists('nymia_format_currency_for_display')) {
function nymia_format_currency_for_display($amount, $currency = '') {
    $amount = max(0.0, (float) $amount);
    $currency = $currency ? strtoupper($currency) : strtoupper(get_option('nymia_stripe_currency', 'USD'));

    if (function_exists('wc_price')) {
        $formatted = wc_price($amount, array('currency' => $currency));
        return strip_tags($formatted);
    }

    $symbol = '';
    if (function_exists('get_woocommerce_currency_symbol')) {
        $symbol = get_woocommerce_currency_symbol($currency);
    }

    if ($symbol === '' || $symbol === $currency) {
        switch ($currency) {
            case 'USD':
                $symbol = '$';
                break;
            case 'EUR':
                $symbol = '€';
                break;
            case 'GBP':
                $symbol = '£';
                break;
            case 'CAD':
                $symbol = 'CA$';
                break;
            case 'AUD':
                $symbol = 'A$';
                break;
            default:
                $symbol = '$';
                break;
        }
    }

    return $symbol . number_format_i18n($amount, 2);
}}

if (!function_exists('nymia_get_platform_commission_rate')) {
function nymia_get_platform_commission_rate() {
    $rate = floatval(get_option('nymia_platform_commission_rate', 20));
    if ($rate < 0) {
        $rate = 0;
    }
    if ($rate > 95) {
        $rate = 95;
    }
    return $rate;
}}

if (!function_exists('nymia_get_creator_share_percentage')) {
function nymia_get_creator_share_percentage() {
    return 100 - nymia_get_platform_commission_rate();
}}

if (!function_exists('nymia_calculate_creator_share')) {
function nymia_calculate_creator_share($amount, $precision = 2) {
    $amount = (float) $amount;
    if ($amount <= 0) {
        return 0.0;
    }
    $share = ($amount * nymia_get_creator_share_percentage()) / 100;
    return round($share, $precision);
}}

if (!function_exists('nymia_collect_creator_charges')) {
function nymia_collect_creator_charges($user_id, $start = null, $end = null, $args = array()) {
    $user_id = (int) $user_id;
    if (!$user_id) {
        return array(
            'amount'       => 0.0,
            'share_amount' => 0.0,
            'currency'     => strtoupper(get_option('nymia_stripe_currency', 'USD')),
            'charges'      => array(),
        );
    }

    $secret_key = get_option('nymia_stripe_secret_key', '');
    if (empty($secret_key)) {
        return array(
            'amount'       => 0.0,
            'share_amount' => 0.0,
            'currency'     => strtoupper(get_option('nymia_stripe_currency', 'USD')),
            'charges'      => array(),
        );
    }

    $defaults = array(
        'max_iterations' => 10,
        'limit'          => 100,
        'status'         => 'succeeded',
        'return_charges' => false,
    );
    $args = wp_parse_args($args, $defaults);

    $cache_key = 'nymia_creator_charges_' . md5(
        $user_id . '|' .
        (string) $start . '|' .
        (string) $end . '|' .
        wp_json_encode($args) . '|' .
        substr($secret_key, 0, 8)
    );

    $cached = get_transient($cache_key);
    if ($cached !== false) {
        return $cached;
    }

    $params = array(
        'limit'                => (int) $args['limit'],
        'metadata[creator_id]' => (string) $user_id,
    );

    if (!empty($args['status'])) {
        $params['status'] = $args['status'];
    }

    if ($start !== null) {
        $params['created[gte]'] = max(0, (int) $start);
    }

    if ($end !== null) {
        $params['created[lt]'] = max(0, (int) $end);
    }

    $results = array(
        'amount'       => 0.0,
        'share_amount' => 0.0,
        'currency'     => '',
        'charges'      => array(),
    );

    $iterations = 0;
    $starting_after = null;
    $has_more = false;
    $default_currency = strtoupper(get_option('nymia_stripe_currency', 'USD'));

    do {
        $iterations++;

        $request_params = $params;
        if ($starting_after) {
            $request_params['starting_after'] = $starting_after;
        }

        $endpoint = add_query_arg($request_params, 'https://api.stripe.com/v1/charges');
        $response = wp_remote_get($endpoint, array(
            'timeout' => 20,
            'headers' => array(
                'Authorization'  => 'Bearer ' . $secret_key,
                'Stripe-Version' => '2023-10-16',
            ),
        ));

        if (is_wp_error($response)) {
            break;
        }

        $code = wp_remote_retrieve_response_code($response);
        if ($code >= 400) {
            break;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($body) || empty($body['data']) || !is_array($body['data'])) {
            break;
        }

        foreach ($body['data'] as $charge) {
            if (!is_array($charge)) {
                continue;
            }

            $currency = isset($charge['currency']) ? strtoupper($charge['currency']) : '';
            if ($results['currency'] === '') {
                $results['currency'] = $currency ? $currency : $default_currency;
            }

            if ($currency && $results['currency'] && $currency !== $results['currency']) {
                continue;
            }

            $amount_captured = isset($charge['amount_captured']) ? (int) $charge['amount_captured'] : (isset($charge['amount']) ? (int) $charge['amount'] : 0);
            $amount_refunded = isset($charge['amount_refunded']) ? (int) $charge['amount_refunded'] : 0;
            $net_amount = ($amount_captured - $amount_refunded) / 100;

            if ($net_amount <= 0) {
                continue;
            }

            $results['amount'] += $net_amount;
            $share_value = nymia_calculate_creator_share($net_amount);
            $results['share_amount'] += $share_value;

            if (!empty($args['return_charges'])) {
                $results['charges'][] = array(
                    'id'          => isset($charge['id']) ? $charge['id'] : '',
                    'amount'      => $net_amount,
                    'share_amount'=> $share_value,
                    'created'     => isset($charge['created']) ? (int) $charge['created'] : 0,
                    'currency'    => $currency ?: $default_currency,
                    'status'      => isset($charge['status']) ? $charge['status'] : '',
                    'description' => isset($charge['description']) ? $charge['description'] : '',
                    'metadata'    => isset($charge['metadata']) && is_array($charge['metadata']) ? $charge['metadata'] : array(),
                    'payment_method' => isset($charge['payment_method_details']['type']) ? $charge['payment_method_details']['type'] : '',
                );
            }
        }

        $has_more = !empty($body['has_more']);
        if ($has_more) {
            $last_item = end($body['data']);
            $starting_after = isset($last_item['id']) ? $last_item['id'] : null;
        }
    } while ($has_more && $iterations < (int) $args['max_iterations']);

    if ($results['currency'] === '') {
        $results['currency'] = $default_currency;
    }

    set_transient($cache_key, $results, 5 * MINUTE_IN_SECONDS);

    return $results;
}}

if (!function_exists('nymia_get_creator_chart_data')) {
function nymia_get_creator_chart_data($user_id, $days = 30) {
    $user_id = (int) $user_id;
    $days = (int) $days;
    if ($days < 1) {
        $days = 1;
    }
    if ($days > 365) {
        $days = 365;
    }

    $now_gmt = current_time('timestamp', true);
    $start = $now_gmt - ($days * DAY_IN_SECONDS);
    $charges = nymia_collect_creator_charges($user_id, $start, $now_gmt, array(
        'return_charges' => true,
        'limit'          => 200,
        'max_iterations' => 15,
    ));

    $currency = isset($charges['currency']) ? $charges['currency'] : strtoupper(get_option('nymia_stripe_currency', 'USD'));
    $timezone = wp_timezone();

    $buckets = array();
    for ($i = $days - 1; $i >= 0; $i--) {
        $bucket_timestamp = $now_gmt - ($i * DAY_IN_SECONDS);
        $date_key = wp_date('Y-m-d', $bucket_timestamp, $timezone);
        $buckets[$date_key] = 0.0;
    }

    if (!empty($charges['charges'])) {
        foreach ($charges['charges'] as $charge) {
            $created = isset($charge['created']) ? (int) $charge['created'] : 0;
            if (!$created) {
                continue;
            }
            if ($created < $start || $created > $now_gmt) {
                continue;
            }
            $date_key = wp_date('Y-m-d', $created, $timezone);
            if (!isset($buckets[$date_key])) {
                $buckets[$date_key] = 0.0;
            }
            $share_value = isset($charge['share_amount'])
                ? (float) $charge['share_amount']
                : nymia_calculate_creator_share(isset($charge['amount']) ? $charge['amount'] : 0);
            $buckets[$date_key] += $share_value;
        }
    }

    $labels = array();
    $amounts = array();
    foreach ($buckets as $date_key => $amount) {
        $timestamp = strtotime($date_key . ' 00:00:00');
        $labels[] = wp_date(apply_filters('nymia_creator_chart_date_format', 'M j', $timestamp), $timestamp, $timezone);
        $amounts[] = round($amount, 2);
    }

    return array(
        'labels'   => $labels,
        'amounts'  => $amounts,
        'currency' => $currency,
    );
}}

if (!function_exists('nymia_get_creator_transactions')) {
function nymia_get_creator_transactions($user_id, $limit = 10) {
    $user_id = (int) $user_id;
    $limit = (int) $limit;
    if ($limit < 1) {
        $limit = 1;
    }

    $charges = nymia_collect_creator_charges($user_id, null, null, array(
        'return_charges' => true,
        'limit'          => max(50, $limit),
        'max_iterations' => 20,
    ));

    $items = isset($charges['charges']) && is_array($charges['charges']) ? $charges['charges'] : array();
    if (empty($items)) {
        return array();
    }

    usort($items, static function ($a, $b) {
        $a_time = isset($a['created']) ? (int) $a['created'] : 0;
        $b_time = isset($b['created']) ? (int) $b['created'] : 0;
        return $b_time <=> $a_time;
    });

    $items = array_slice($items, 0, $limit);
    $timezone = wp_timezone();
    $transactions = array();

    foreach ($items as $charge) {
        $timestamp = isset($charge['created']) ? (int) $charge['created'] : 0;
        $date_display = $timestamp ? wp_date(get_option('date_format'), $timestamp, $timezone) : __('Unknown date', 'nymia');
        $metadata = isset($charge['metadata']) && is_array($charge['metadata']) ? $charge['metadata'] : array();
        $description = isset($charge['description']) && $charge['description'] !== '' ? $charge['description'] : '';

        if ($description === '' && !empty($metadata['content_title'])) {
            $description = $metadata['content_title'];
        } elseif ($description === '' && !empty($metadata['product_title'])) {
            $description = $metadata['product_title'];
        }

        if ($description === '') {
            $description = sprintf(__('Charge %s', 'nymia'), isset($charge['id']) ? $charge['id'] : '#');
        }

        $type_slug = '';
        if (!empty($metadata['content_type'])) {
            $type_slug = sanitize_key($metadata['content_type']);
        } elseif (!empty($metadata['product_type'])) {
            $type_slug = sanitize_key($metadata['product_type']);
        }

        $type_map = array(
            'audio'    => __('Audio', 'nymia'),
            'ebook'    => __('Ebook', 'nymia'),
            'live'     => __('Live', 'nymia'),
            'tips'     => __('Tip', 'nymia'),
            'tip'      => __('Tip', 'nymia'),
            'donation' => __('Tip', 'nymia'),
            'payout'   => __('Payout', 'nymia'),
        );

        $type_label = isset($type_map[$type_slug]) ? $type_map[$type_slug] : __('Purchase', 'nymia');
        if ($type_label === __('Purchase', 'nymia')) {
            $type_slug = 'purchase';
        }

        $status_raw = isset($charge['status']) ? sanitize_key($charge['status']) : 'succeeded';
        $status_map = array(
            'succeeded' => array(__('Completed', 'nymia'), 'completed'),
            'paid'      => array(__('Completed', 'nymia'), 'completed'),
            'pending'   => array(__('Pending', 'nymia'), 'processing'),
            'processing'=> array(__('Processing', 'nymia'), 'processing'),
            'failed'    => array(__('Failed', 'nymia'), 'failed'),
            'canceled'  => array(__('Canceled', 'nymia'), 'failed'),
            'refunded'  => array(__('Refunded', 'nymia'), 'refunded'),
        );
        $status_pair = isset($status_map[$status_raw]) ? $status_map[$status_raw] : array(ucfirst($status_raw), 'processing');

        $amount = isset($charge['amount']) ? (float) $charge['amount'] : 0.0;
        $share_amount = isset($charge['share_amount']) ? (float) $charge['share_amount'] : nymia_calculate_creator_share($amount);
        $currency = isset($charge['currency']) ? $charge['currency'] : (isset($charges['currency']) ? $charges['currency'] : strtoupper(get_option('nymia_stripe_currency', 'USD')));
        $amount_display = nymia_format_currency_for_display(abs($share_amount), $currency);
        $amount_direction = $share_amount >= 0 ? 'positive' : 'negative';

        $transactions[] = array(
            'date_display'  => $date_display,
            'datetime'      => $timestamp ? wp_date(get_option('date_format') . ' ' . get_option('time_format'), $timestamp, $timezone) : '',
            'description'   => $description,
            'type_label'    => $type_label,
            'type_slug'     => $type_slug,
            'status_label'  => $status_pair[0],
            'status_slug'   => $status_pair[1],
            'amount_display'=> $amount_display,
            'amount_sign'   => $amount_direction,
        );
    }

    return $transactions;
}}

if (!function_exists('nymia_ajax_get_creator_transactions')) {
function nymia_ajax_get_creator_transactions() {
    check_ajax_referer('nymia_creator_transactions', 'nonce');

    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('You must be logged in to view transactions.', 'nymia')));
    }

    $limit = isset($_POST['limit']) ? (int) $_POST['limit'] : 50;
    if ($limit < 1) {
        $limit = 1;
    }
    if ($limit > 200) {
        $limit = 200;
    }

    $transactions = nymia_get_creator_transactions(get_current_user_id(), $limit);

    wp_send_json_success(array(
        'transactions' => $transactions,
    ));
}}
add_action('wp_ajax_nymia_get_creator_transactions', 'nymia_ajax_get_creator_transactions');
add_action('wp_ajax_nopriv_nymia_get_creator_transactions', 'nymia_ajax_get_creator_transactions');

if (!function_exists('nymia_get_creator_breakdown')) {
function nymia_get_creator_breakdown($user_id, $charges = null) {
    $user_id = (int) $user_id;
    if (!$user_id) {
        return array(
            'total_amount' => 0.0,
            'currency'     => strtoupper(get_option('nymia_stripe_currency', 'USD')),
            'segments'     => array(),
        );
    }

    if (!$charges) {
        $charges = nymia_collect_creator_charges($user_id, null, null, array(
            'return_charges' => true,
            'limit'          => 200,
            'max_iterations' => 20,
        ));
    }

    $currency = isset($charges['currency']) ? $charges['currency'] : strtoupper(get_option('nymia_stripe_currency', 'USD'));
    $items = isset($charges['charges']) && is_array($charges['charges']) ? $charges['charges'] : array();

    if (empty($items)) {
        return array(
            'total_amount' => 0.0,
            'currency'     => $currency,
            'segments'     => array(),
        );
    }

    $segment_totals = array();
    $type_labels = array(
        'audio'    => __('Audio Content', 'nymia'),
        'ebook'    => __('Ebooks', 'nymia'),
        'tips'     => __('Ebooks', 'nymia'),
        'tip'      => __('Ebooks', 'nymia'),
        'donation' => __('Ebooks', 'nymia'),
        'live'     => __('Live Streams', 'nymia'),
        'payout'   => __('Payouts', 'nymia'),
    );

    $type_icons = array(
        'audio'    => 'audio',
        'ebook'    => 'ebook',
        'tips'     => 'ebook',
        'tip'      => 'ebook',
        'donation' => 'ebook',
        'live'     => 'live',
        'payout'   => 'payout',
    );

    $total_amount = 0.0;
    foreach ($items as $charge) {
        $amount = isset($charge['amount']) ? (float) $charge['amount'] : 0.0;
        $share_amount = isset($charge['share_amount']) ? (float) $charge['share_amount'] : nymia_calculate_creator_share($amount);
        if ($share_amount <= 0) {
            continue;
        }

        $total_amount += $share_amount;

        $metadata = isset($charge['metadata']) && is_array($charge['metadata']) ? $charge['metadata'] : array();
        $type_slug = '';
        if (!empty($metadata['content_type'])) {
            $type_slug = sanitize_key($metadata['content_type']);
        } elseif (!empty($metadata['product_type'])) {
            $type_slug = sanitize_key($metadata['product_type']);
        } elseif (!empty($metadata['transaction_type'])) {
            $type_slug = sanitize_key($metadata['transaction_type']);
        }

        if ($type_slug === '') {
            $type_slug = 'purchase';
        }
        if (!isset($segment_totals[$type_slug])) {
            $segment_totals[$type_slug] = 0.0;
        }
        $segment_totals[$type_slug] += $share_amount;
    }

    if ($total_amount <= 0) {
        return array(
            'total_amount' => 0.0,
            'currency'     => $currency,
            'segments'     => array(),
        );
    }

    arsort($segment_totals);
    $segments = array();

    foreach ($segment_totals as $slug => $amount) {
        $label = isset($type_labels[$slug]) ? $type_labels[$slug] : __('Other', 'nymia');
        $icon = isset($type_icons[$slug]) ? $type_icons[$slug] : 'other';
        $percent = ($amount / $total_amount) * 100;
        $segments[] = array(
            'slug'      => $slug,
            'label'     => $label,
            'icon'      => $icon,
            'amount'    => $amount,
            'amount_display' => nymia_format_currency_for_display($amount, $currency),
            'percent'   => round($percent, 1),
        );
    }

    return array(
        'total_amount' => $total_amount,
        'currency'     => $currency,
        'segments'     => $segments,
    );
}}

if (!function_exists('nymia_ajax_get_creator_earnings_chart')) {
function nymia_ajax_get_creator_earnings_chart() {
    check_ajax_referer('nymia_creator_earnings_chart', 'nonce');

    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('You must be logged in to view earnings data.', 'nymia')));
    }

    $user_id = get_current_user_id();
    $period = isset($_POST['period']) ? (int) $_POST['period'] : 30;
    if ($period < 1) {
        $period = 1;
    }
    if ($period > 365) {
        $period = 365;
    }

    $chart = nymia_get_creator_chart_data($user_id, $period);
    $currency_symbol = preg_replace('/[0-9\.,\s]/', '', nymia_format_currency_for_display(0, $chart['currency']));

    wp_send_json_success(array(
        'labels'   => $chart['labels'],
        'amounts'  => $chart['amounts'],
        'currency' => $chart['currency'],
        'currencySymbol' => $currency_symbol ? $currency_symbol : '$',
    ));
}}
add_action('wp_ajax_nymia_get_creator_earnings_chart', 'nymia_ajax_get_creator_earnings_chart');
add_action('wp_ajax_nopriv_nymia_get_creator_earnings_chart', 'nymia_ajax_get_creator_earnings_chart');

    // ========================================
    // CREATE AUDIO LIBRARY PAGE
    // ========================================
    $audio_page = get_page_by_path('audio');
    
    if (!$audio_page) {
        $audio_data = array(
            'post_title'    => 'Audio',
            'post_content'  => 'Browse and listen to audio posts.',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_name'     => 'audio',
            'post_author'   => 1,
            'page_template' => 'page-audio.php',
        );
        
        $audio_id = wp_insert_post($audio_data);
    }
    
    // ========================================
    // CREATE SINGLE AUDIO PAGE
    // ========================================
    $single_audio_page = get_page_by_path('single-audio');
    
    if (!$single_audio_page) {
        $single_audio_data = array(
            'post_title'    => 'Single Audio',
            'post_content'  => 'Individual audio creator page with track list.',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_name'     => 'single-audio',
            'post_author'   => 1,
        );
        
        $single_audio_id = wp_insert_post($single_audio_data);
        
        // Set the template for the single audio page
        if ($single_audio_id) {
            update_post_meta($single_audio_id, '_wp_page_template', 'page-single-audio.php');
        }
        
        // Set the template for the audio page
        if (isset($audio_id) && $audio_id) {
            update_post_meta($audio_id, '_wp_page_template', 'page-audio.php');
        }
    } else {
        // Always update template to ensure it's correct
        update_post_meta($single_audio_page->ID, '_wp_page_template', 'page-single-audio.php');
        
        // Also update audio page template if needed
        if (isset($audio_page) && $audio_page) {
            update_post_meta($audio_page->ID, '_wp_page_template', 'page-audio.php');
        }
    }
    
    // ========================================
    // CREATE EBOOK LIBRARY PAGE
    // ========================================
    $ebook_page = get_page_by_path('ebook');
    
    if (!$ebook_page) {
        $ebook_data = array(
            'post_title'    => 'Ebook',
            'post_content'  => 'Browse and read premium Ebook content.',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_name'     => 'ebook',
            'post_author'   => 1,
            'page_template' => 'page-ebook.php',
        );
        
        $ebook_id = wp_insert_post($ebook_data);
        
        // Set the template for the Ebook page
        if ($ebook_id) {
            update_post_meta($ebook_id, '_wp_page_template', 'page-ebook.php');
        }
    } else {
        // Update template if page exists but doesn't have template
        $template = get_post_meta($ebook_page->ID, '_wp_page_template', true);
        if ($template !== 'page-ebook.php') {
            update_post_meta($ebook_page->ID, '_wp_page_template', 'page-ebook.php');
        }
    }
    
    // ========================================
    // CREATE SINGLE EBOOK PAGE
    // ========================================
    $single_ebook_page = get_page_by_path('single-ebook');
    
    if (!$single_ebook_page) {
        $single_ebook_data = array(
            'post_title'    => 'Single Ebook',
            'post_content'  => 'Single Ebook reader page.',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_name'     => 'single-ebook',
            'post_author'   => 1,
            'page_template' => 'page-single-ebook.php',
        );
        
        $single_ebook_id = wp_insert_post($single_ebook_data);
        
        // Set the template for the single Ebook page
        if ($single_ebook_id) {
            update_post_meta($single_ebook_id, '_wp_page_template', 'page-single-ebook.php');
        }
    } else {
        // Update template if page exists but doesn't have template
        $template = get_post_meta($single_ebook_page->ID, '_wp_page_template', true);
        if ($template !== 'page-single-ebook.php') {
            update_post_meta($single_ebook_page->ID, '_wp_page_template', 'page-single-ebook.php');
        }
    }
    
    // ========================================
    // CREATE SINGLE POST PAGE
    // ========================================
    $single_post_page = get_page_by_path('single-post');
    
    if (!$single_post_page) {
        $single_post_data = array(
            'post_title'    => 'Single Post',
            'post_content'  => 'Individual social post display page.',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_name'     => 'single-post',
            'post_author'   => 1,
            'page_template' => 'page-single-post.php',
        );
        
        $single_post_id = wp_insert_post($single_post_data);
        
        // Set the template for the single post page
        if ($single_post_id) {
            update_post_meta($single_post_id, '_wp_page_template', 'page-single-post.php');
        }
    } else {
        // Update template if page exists but doesn't have template
        $template = get_post_meta($single_post_page->ID, '_wp_page_template', true);
        if ($template !== 'page-single-post.php') {
            update_post_meta($single_post_page->ID, '_wp_page_template', 'page-single-post.php');
        }
    }
    
    // ========================================
    // CREATE USER PROFILE PAGE
    // ========================================
    $profile_page = get_page_by_path('profile');
    
    if (!$profile_page) {
        $profile_data = array(
            'post_title'    => 'Profile',
            'post_content'  => 'User profile page with personal information and statistics.',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_name'     => 'profile',
            'post_author'   => 1,
            'page_template' => 'page-profile.php',
        );
        
        $profile_id = wp_insert_post($profile_data);
        
        // Set the template for the profile page
        if ($profile_id) {
            update_post_meta($profile_id, '_wp_page_template', 'page-profile.php');
        }
    } else {
        // Update template if page exists but doesn't have the template assigned
        $template = get_post_meta($profile_page->ID, '_wp_page_template', true);
        if (empty($template) || $template === 'default') {
            update_post_meta($profile_page->ID, '_wp_page_template', 'page-profile.php');
        }
    }
    
    // ========================================
    // CREATE POLICIES PAGE
    // ========================================
    $policies_page = get_page_by_path('policies');
    
    if (!$policies_page) {
        $policies_data = array(
            'post_title'    => 'Policies',
            'post_content'  => 'Platform policies, terms of service, and community guidelines.',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_name'     => 'policies',
            'post_author'   => 1,
            'page_template' => 'page-policies.php',
        );
        
        $policies_id = wp_insert_post($policies_data);
        
        // Set the template for the policies page
        if ($policies_id) {
            update_post_meta($policies_id, '_wp_page_template', 'page-policies.php');
        }
    } else {
        // Update template if page exists but doesn't have the template assigned
        $template = get_post_meta($policies_page->ID, '_wp_page_template', true);
        if (empty($template) || $template === 'default') {
            update_post_meta($policies_page->ID, '_wp_page_template', 'page-policies.php');
        }
    }
    
    // ========================================
    // CREATE PRIVACY POLICY PAGE
    // ========================================
    $privacy_page = get_page_by_path('privacy');
    
    if (!$privacy_page) {
        $privacy_data = array(
            'post_title'    => 'Privacy Policy',
            'post_content'  => 'Your privacy and trust matter to us. Please read our privacy policy carefully.',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_name'     => 'privacy',
            'post_author'   => 1,
            'page_template' => 'page-privacy.php',
        );
        
        $privacy_id = wp_insert_post($privacy_data);
        
        // Set the template for the privacy page
        if ($privacy_id) {
            update_post_meta($privacy_id, '_wp_page_template', 'page-privacy.php');
        }
    } else {
        // Update template if page exists but doesn't have the template assigned
        $template = get_post_meta($privacy_page->ID, '_wp_page_template', true);
        if (empty($template) || $template === 'default') {
            update_post_meta($privacy_page->ID, '_wp_page_template', 'page-privacy.php');
        }
    }
    
    // ========================================
    // CREATE EARNINGS DASHBOARD PAGE
    // ========================================
    $earnings_page = get_page_by_path('earnings');
    
    if (!$earnings_page) {
        $earnings_data = array(
            'post_title'    => 'Earnings',
            'post_content'  => 'Track your revenue, manage payouts, and view transaction history.',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_name'     => 'earnings',
            'post_author'   => 1,
            'page_template' => 'page-earnings.php',
        );
        
        $earnings_id = wp_insert_post($earnings_data);
        
        // Set the template for the earnings page
        if ($earnings_id) {
            update_post_meta($earnings_id, '_wp_page_template', 'page-earnings.php');
        }
    } else {
        // Update template if page exists but doesn't have the template assigned
        $template = get_post_meta($earnings_page->ID, '_wp_page_template', true);
        if (empty($template) || $template === 'default') {
            update_post_meta($earnings_page->ID, '_wp_page_template', 'page-earnings.php');
        }
    }
    
    // ========================================
    // CREATE CONTENT CREATION PAGE
    // ========================================
    $create_page = get_page_by_path('create');
    
    if (!$create_page) {
        $create_data = array(
            'post_title'    => 'Create',
            'post_content'  => 'Create new content - Go Live, upload Audio, or create Text posts.',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_name'     => 'create',
            'post_author'   => 1,
            'page_template' => 'page-create.php',
        );
        
        $create_id = wp_insert_post($create_data);
        
        // Set the template for the create page
        if ($create_id) {
            update_post_meta($create_id, '_wp_page_template', 'page-create.php');
        }
    } else {
        // Update template if page exists but doesn't have the template assigned
        $template = get_post_meta($create_page->ID, '_wp_page_template', true);
        if (empty($template) || $template === 'default') {
            update_post_meta($create_page->ID, '_wp_page_template', 'page-create.php');
        }
    }
    
    // ========================================
    // CREATE EMAIL VERIFICATION PAGE
    // ========================================
    $verify_email_page = get_page_by_path('verify-email');
    
    if (!$verify_email_page) {
        $verify_email_data = array(
            'post_title'    => 'Verify Email',
            'post_content'  => 'Email verification page for new user registrations.',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_name'     => 'verify-email',
            'post_author'   => 1,
            'page_template' => 'page-verify-email.php',
        );
        
        $verify_email_id = wp_insert_post($verify_email_data);
        
        // Set the template for the verify email page
        if ($verify_email_id) {
            update_post_meta($verify_email_id, '_wp_page_template', 'page-verify-email.php');
        }
    } else {
        // Update template if page exists but doesn't have the template assigned
        $template = get_post_meta($verify_email_page->ID, '_wp_page_template', true);
        if (empty($template) || $template === 'default') {
            update_post_meta($verify_email_page->ID, '_wp_page_template', 'page-verify-email.php');
        }
    }
    
    // ========================================
    // CREATE CHECKOUT PAGE
    // ========================================
    $checkout_page = get_page_by_path('checkout');
    
    if (!$checkout_page) {
        $checkout_data = array(
            'post_title'    => 'Checkout',
            'post_content'  => 'Ebook checkout and payment page.',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_name'     => 'checkout',
            'post_author'   => 1,
            'page_template' => 'page-checkout.php',
        );
        
        $checkout_id = wp_insert_post($checkout_data);
        
        // Set the template for the checkout page
        if ($checkout_id) {
            update_post_meta($checkout_id, '_wp_page_template', 'page-checkout.php');
        }
    } else {
        // Update template if page exists but doesn't have the template assigned
        $template = get_post_meta($checkout_page->ID, '_wp_page_template', true);
        if (empty($template) || $template === 'default') {
            update_post_meta($checkout_page->ID, '_wp_page_template', 'page-checkout.php');
        }
    }
    
    // ========================================
    // CREATE MESSAGES PAGE
    // ========================================
    $messages_page = get_page_by_path('messages');
    
    if (!$messages_page) {
        $messages_data = array(
            'post_title'    => 'Messages',
            'post_content'  => '',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_name'     => 'messages',
            'post_author'   => 1,
            'page_template' => 'page-messages.php',
        );
        
        $messages_id = wp_insert_post($messages_data);
        if ($messages_id) {
            update_post_meta($messages_id, '_wp_page_template', 'page-messages.php');
        }
    } else {
        $template = get_post_meta($messages_page->ID, '_wp_page_template', true);
        if (empty($template) || $template === 'default') {
            update_post_meta($messages_page->ID, '_wp_page_template', 'page-messages.php');
        }
    }

    // ========================================
    // CREATE SERVICES / GIGS CATALOG PAGE
    // ========================================
    $services_page = get_page_by_path('services');
    if (!$services_page) {
        $services_data = array(
            'post_title'    => 'Services',
            'post_content'  => '',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_name'     => 'services',
            'post_author'   => 1,
            'page_template' => 'page-services.php',
        );
        $services_id = wp_insert_post($services_data);
        if ($services_id) {
            update_post_meta($services_id, '_wp_page_template', 'page-services.php');
        }
    } else {
        $template = get_post_meta($services_page->ID, '_wp_page_template', true);
        if (empty($template) || $template === 'default') {
            update_post_meta($services_page->ID, '_wp_page_template', 'page-services.php');
        }
    }
} // END: nymia_create_dashboard_page()

/**
 * Ensure Messages, Verify Email, Services / Gigs, and Front Page / Dashboard templates are reliably loaded
 */
add_filter('template_include', function ($template) {
    // If viewing the home / front page or root URI or dashboard
    $site_path = trim(parse_url(home_url(), PHP_URL_PATH) ?: '', '/');
    $request_uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
    $path = trim(parse_url($request_uri, PHP_URL_PATH) ?: '', '/');
    if ($site_path && strpos($path, $site_path) === 0) {
        $path = trim(substr($path, strlen($site_path)), '/');
    }
    if (is_front_page() || is_home() || is_page('dashboard') || $path === '' || $path === 'dashboard' || $path === 'index.php') {
        $front_template = locate_template('front-page.php');
        if ($front_template) {
            return $front_template;
        }
        $home_template = locate_template('home.php');
        if ($home_template) {
            return $home_template;
        }
        $index_template = locate_template('index.php');
        if ($index_template) {
            return $index_template;
        }
    }
    if (is_page('services') || is_page('gigs') || (isset($_SERVER['REQUEST_URI']) && preg_match('#/(services|gigs)/?(\?.*)?$#i', $_SERVER['REQUEST_URI']))) {
        $services_template = locate_template('page-services.php');
        if ($services_template) {
            return $services_template;
        }
    }
    if (is_page('messages') || (isset($_SERVER['REQUEST_URI']) && preg_match('#/messages/?(\?.*)?$#i', $_SERVER['REQUEST_URI']))) {
        $messages_template = locate_template('page-messages.php');
        if ($messages_template) {
            return $messages_template;
        }
    }
    if (is_page('verify-email') || (isset($_SERVER['REQUEST_URI']) && preg_match('#/verify-email/?(\?.*)?$#i', $_SERVER['REQUEST_URI']))) {
        $verify_template = locate_template('page-verify-email.php');
        if ($verify_template) {
            return $verify_template;
        }
    }
    return $template;
}, 99);

/**
 * Ensure Dashboard page is set as static front page automatically
 */
add_action('init', function () {
    $dashboard_page = get_page_by_path('dashboard');
    if (!$dashboard_page) {
        $pages = get_posts(array(
            'post_type' => 'page',
            'title' => 'Dashboard',
            'post_status' => 'publish',
            'numberposts' => 1,
        ));
        if (!empty($pages)) {
            $dashboard_page = $pages[0];
        }
    }
    if ($dashboard_page) {
        $current_show = get_option('show_on_front');
        $current_front = (int) get_option('page_on_front');
        if ($current_show !== 'page' || $current_front !== (int) $dashboard_page->ID) {
            update_option('show_on_front', 'page');
            update_option('page_on_front', (int) $dashboard_page->ID);
        }
    }
}, 20);

/**
 * ENQUEUE SCRIPTS AND STYLES
 * ---------------------------
 * Loads the theme's CSS and JavaScript files
 * Hooks into: wp_enqueue_scripts
 */
function nymia_scripts() {
    // LOAD MAIN STYLESHEET
    wp_enqueue_style('nymia-style', get_stylesheet_uri(), array(), NYMIA_THEME_VERSION);
    
    // LOAD CUSTOM JAVASCRIPT (mobile menu, interactions)
    wp_enqueue_script('nymia-script', get_template_directory_uri() . '/js/main.js', array('jquery'), NYMIA_THEME_VERSION, true);
    
    // ENSURE JQUERY IS LOADED
    wp_enqueue_script('jquery');
    
    // LOAD FOLLOWERS SYSTEM CSS
    wp_enqueue_style('nymia-followers-style', get_template_directory_uri() . '/followers/css/followers.css', array(), NYMIA_THEME_VERSION);
    
    // LOAD FOLLOWERS SYSTEM JAVASCRIPT
    wp_enqueue_script('nymia-followers-script', get_template_directory_uri() . '/followers/js/followers.js', array('jquery'), NYMIA_THEME_VERSION, true);
    
    // LOAD NOTIFICATIONS SYSTEM CSS & JS (only for logged-in users)
    if (is_user_logged_in()) {
        wp_enqueue_style('nymia-notifications-style', get_template_directory_uri() . '/notifications/css/notifications.css', array(), NYMIA_THEME_VERSION);
        wp_enqueue_script('nymia-notifications-script', get_template_directory_uri() . '/notifications/js/notifications.js', array('jquery'), NYMIA_THEME_VERSION, true);
    }
    
    // ZEGO UIKit Prebuilt (only loaded on streaming / audio / creator pages that use it)
    if (is_page(array('live-audio', 'single-audio', 'create', 'audio')) || is_page_template(array('page-live-audio.php', 'page-single-audio.php', 'page-create.php', 'page-audio.php'))) {
        wp_enqueue_script('nymia-zego-uikit', 'https://cdn.jsdelivr.net/npm/@zegocloud/zego-uikit-prebuilt/zego-uikit-prebuilt.js', array(), null, true);
    }
    
    $current_user = wp_get_current_user();
    $current_user_id = get_current_user_id();
    $current_user_roles = is_user_logged_in() ? (array) $current_user->roles : array();
    $privileged_roles = apply_filters('nymia_paid_audio_privileged_roles', array('administrator', 'editor', 'author', 'shop_manager'));

    $ajax_data = array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('nymia_audio_upload'),
        'followNonce' => wp_create_nonce('nymia_follow_action'),
        'zegoNonce' => wp_create_nonce('nymia_zego_action'),
        'purchaseNonce' => wp_create_nonce('nymia_purchase_ebook'),
        'checkoutNonce' => wp_create_nonce('nymia_checkout'),
        'textPostNonce' => wp_create_nonce('nymia_text_post'),
        'ebookBookmarkNonce' => wp_create_nonce('nymia_ebook_bookmark'),
        'searchNonce' => wp_create_nonce('nymia_live_search'),
        'currentUserId' => $current_user_id,
        'currentUserRoles' => $current_user_roles,
        'isLoggedIn' => is_user_logged_in(),
        'paidAudioPrivilegedRoles' => $privileged_roles
    );

    // LOCALIZE SCRIPT: Pass data to JavaScript
    wp_localize_script('nymia-script', 'nymiaAjax', $ajax_data);
    
    // Localize followers script with the same AJAX data
    wp_localize_script('nymia-followers-script', 'nymiaAjax', $ajax_data);

    // Load Ebook Library interactions on Ebook pages
    if (is_page('ebook') || is_page('single-ebook')) {
        wp_enqueue_script('nymia-ebook-library', get_template_directory_uri() . '/ebook-archive/js/ebook-library.js', array(), '1.0.0', true);
    }
} // END: nymia_scripts()
add_action('wp_enqueue_scripts', 'nymia_scripts');

/**
 * REGISTER WIDGET AREAS
 * ---------------------
 * Registers sidebar widgets for the theme
 * Hooks into: widgets_init
 */
function nymia_widgets_init() {
    register_sidebar(array(
        'name'          => __('Sidebar', 'nymia'),
        'id'            => 'sidebar-1',
        'description'   => __('Add widgets here.', 'nymia'),
        'before_widget' => '<section id="%1$s" class="widget %2$s">',
        'after_widget'  => '</section>',
        'before_title'  => '<h2 class="widget-title">',
        'after_title'   => '</h2>',
    ));
} // END: nymia_widgets_init()
add_action('widgets_init', 'nymia_widgets_init');

/**
 * CUSTOM EXCERPT LENGTH
 * ---------------------
 * Limits post excerpts to 20 words
 * Hooks into: excerpt_length filter
 */
function nymia_excerpt_length($length) {
    return 20;
} // END: nymia_excerpt_length()
add_filter('excerpt_length', 'nymia_excerpt_length');

/**
 * CUSTOM EXCERPT SUFFIX
 * ---------------------
 * Changes the "more" text to "..." instead of "[...]"
 * Hooks into: excerpt_more filter
 */
function nymia_excerpt_more($more) {
    return '...';
} // END: nymia_excerpt_more()
add_filter('excerpt_more', 'nymia_excerpt_more');

/**
 * ADD CUSTOM BODY CLASSES
 * -----------------------
 * Adds dashboard-page class for dashboard/front page
 * Adds user role classes
 * Hooks into: body_class filter
 */
function nymia_body_classes($classes) {
    if (is_page('dashboard') || is_front_page()) {
        $classes[] = 'dashboard-page';
    }
    
    // Add user role class
    if (is_user_logged_in()) {
        $user = wp_get_current_user();
        if (in_array('subscriber', $user->roles)) {
            $classes[] = 'subscriber';
        } elseif (in_array('administrator', $user->roles)) {
            $classes[] = 'admin';
        } elseif (in_array('editor', $user->roles)) {
            $classes[] = 'editor';
        } elseif (in_array('author', $user->roles)) {
            $classes[] = 'author';
        }
    }
    
    return $classes;
} // END: nymia_body_classes()
add_filter('body_class', 'nymia_body_classes');

/**
 * GET DASHBOARD DATA
 * ------------------
 * Returns static dashboard content data including:
 * - Recent content
 * - Live audio streaming
 * - Audio books
 * - Suggestions
 * @return array Dashboard data
 */
/**
 * GET DASHBOARD EBOOKS
 * --------------------
 * Retrieves ebooks formatted for dashboard display
 * @return array Formatted ebook data
 */
function nymia_get_dashboard_ebooks() {
    $ebooks = array();
    
    // Get all ebooks if function exists
    if (function_exists('nymia_get_all_ebooks')) {
        $all_ebooks = nymia_get_all_ebooks();
        
        // Limit to 6 ebooks for dashboard
        $all_ebooks = array_slice($all_ebooks, 0, 6);
        
        foreach ($all_ebooks as $ebook) {
            // Get ebook thumbnail or use default
            $image = !empty($ebook['thumbnail']) ? $ebook['thumbnail'] : 
                     (get_template_directory_uri() . '/assets/images/ebook-placeholder.jpg');
            
            // Get author name
            $author_name = !empty($ebook['author']) ? $ebook['author'] : 'Unknown Author';

            // Defaults
            $username = '@' . strtolower(str_replace(' ', '', $author_name));
            $avatar_url = get_template_directory_uri() . '/assets/images/profile.png';

            // Prefer explicit user_id if present in ebook data
            $user = null;
            if (!empty($ebook['user_id'])) {
                $possible_user = get_user_by('id', intval($ebook['user_id']));
                if ($possible_user) { $user = $possible_user; }
            }

            // Fallbacks: try to locate by display_name, user_login, or user_nicename
            if (!$user && !empty($author_name)) {
                // Exact display_name match
                $user = get_user_by('display_name', $author_name);
                if (!$user) {
                    // Broad search across common user fields
                    $query = new WP_User_Query(array(
                        'search' => '*' . esc_attr($author_name) . '*',
                        'search_columns' => array('display_name', 'user_login', 'user_nicename'),
                        'number' => 1,
                    ));
                    $results = $query->get_results();
                    if (!empty($results)) {
                        $user = $results[0];
                    }
                }
            }

            if ($user) {
                $custom_avatar = get_user_meta($user->ID, 'custom_avatar', true);
                $avatar_url = $custom_avatar ?: get_avatar_url($user->ID, array('size' => 150));
                $username = '@' . $user->user_login;
            }
            
            // Format ebook data for dashboard
            $ebooks[] = array(
                'id' => !empty($ebook['id']) ? $ebook['id'] : 0,
                'image' => $image,
                'avatar' => $avatar_url,
                'name' => !empty($ebook['title']) ? $ebook['title'] : 'Untitled Ebook',
                'username' => $username,
                'badge' => 'Read Book',
                'ebook_url' => !empty($ebook['url']) ? $ebook['url'] : '',
            );
        }
    }
    
    // If no ebooks found, return empty array (or keep some fallback if needed)
    if (empty($ebooks)) {
        // Optional: Return empty array or a placeholder
        return array();
    }
    
    return $ebooks;
}

if (!function_exists('nymia_normalize_media_url')) {
function nymia_normalize_media_url($value) {
    if (empty($value) || !is_string($value)) {
        return '';
    }
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    // Already a full or protocol-relative URL
    if (preg_match('#^(https?:)?//#i', $value)) {
        return $value;
    }

    $value = str_replace('\\', '/', $value);
    $uploads = wp_upload_dir();
    $basedir = str_replace('\\', '/', $uploads['basedir']);
    $baseurl = $uploads['baseurl'];

    if (strpos($value, $basedir) === 0) {
        return str_replace($basedir, $baseurl, $value);
    }

    $content_dir = str_replace('\\', '/', WP_CONTENT_DIR);
    if (strpos($value, $content_dir) === 0) {
        $content_url = content_url();
        return str_replace($content_dir, $content_url, $value);
    }

    if ($value[0] === '/') {
        return rtrim(home_url(), '/') . $value;
    }

    return $value;
}}

// ==========================================
// SOCIAL POSTS (TITLE + DESCRIPTION + IMAGE)
// ==========================================
function nymia_prepare_social_post_payload($post) {
    if (!$post instanceof WP_Post) {
        return array();
    }

    $author_id = intval($post->post_author);
    $user = $author_id ? get_userdata($author_id) : null;
    $display_name = $user ? ($user->display_name ?: $user->user_login) : __('Member', 'nymia');
    $username = $user ? '@' . $user->user_login : '@member';
    $avatar = get_template_directory_uri() . '/assets/images/profile.png';
    if ($author_id) {
        $custom_avatar = get_user_meta($author_id, 'custom_avatar', true);
        $avatar = $custom_avatar ?: get_avatar_url($author_id, array('size' => 96));
    }

    $cover = '';
    if ($author_id) {
        $cover = get_user_meta($author_id, 'cover_image', true);
        $cover = nymia_normalize_media_url($cover);
    }
    if (empty($cover)) {
        $cover = get_template_directory_uri() . '/assets/images/blue.png';
    }

    $content_raw = wp_kses_post($post->post_content);
    $content_trimmed = trim($content_raw);
    $excerpt = wp_trim_words(strip_tags($content_trimmed), 16, '…');
    $title = get_the_title($post) ?: __('New Post', 'nymia');

    $image_id = get_post_thumbnail_id($post->ID);
    $image_url = $image_id ? wp_get_attachment_image_url($image_id, 'large') : '';
    if (!$image_url) {
        $image_url = get_post_meta($post->ID, '_nymia_social_image_url', true);
    }
    $image_url = $image_url ? esc_url($image_url) : '';

    // Get likes
    $likes = get_post_meta($post->ID, '_nymia_post_likes', true);
    $likes = is_array($likes) ? $likes : array();
    $like_count = count($likes);
    $current_user_id = get_current_user_id();
    $is_liked = $current_user_id > 0 && in_array($current_user_id, $likes);
    
    // Get comments
    $comments = get_post_meta($post->ID, '_nymia_post_comments', true);
    $comments = is_array($comments) ? $comments : array();
    $comment_count = count($comments);

    return array(
        'id' => $post->ID,
        'author_id' => $author_id,
        'author_name' => $display_name,
        'author_username' => $username,
        'avatar' => $avatar,
        'background' => $cover,
        'title' => $title,
        'description' => wpautop($content_trimmed),
        'excerpt' => $excerpt,
        'image' => $image_url,
        'time_ago' => human_time_diff(get_post_time('U', true, $post), current_time('timestamp')) . ' ' . __('ago', 'nymia'),
        'date' => get_post_time('mysql', false, $post),
        'like_count' => $like_count,
        'is_liked' => $is_liked,
        'comment_count' => $comment_count,
    );
}

function nymia_get_recent_social_posts($limit = 10) {
    // Only allow logged-in users to get posts
    if (!is_user_logged_in()) {
        return array();
    }
    
    $limit = intval($limit);
    if ($limit <= 0) {
        $limit = 10;
    }

    $query = new WP_Query(array(
        'post_type' => 'nymia_social_post',
        'post_status' => 'publish',
        'posts_per_page' => $limit,
        'orderby' => 'date',
        'order' => 'DESC',
    ));

    $posts = array();
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $posts[] = nymia_prepare_social_post_payload(get_post());
        }
        wp_reset_postdata();
    }

    return $posts;
}

function nymia_submit_social_post() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to share a post.', 'nymia')), 401);
    }

    check_ajax_referer('nymia_text_post', 'nonce');

    $title = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
    $description = isset($_POST['description']) ? wp_kses_post(wp_unslash($_POST['description'])) : '';

    if ($title === '') {
        wp_send_json_error(array('message' => __('Please enter a title.', 'nymia')));
    }
    if (trim(strip_tags($description)) === '') {
        wp_send_json_error(array('message' => __('Please enter a description.', 'nymia')));
    }

    $post_id = wp_insert_post(array(
        'post_type' => 'nymia_social_post',
        'post_status' => 'publish',
        'post_title' => mb_substr($title, 0, 140),
        'post_content' => mb_substr($description, 0, 5000),
        'post_author' => get_current_user_id(),
    ), true);

    if (is_wp_error($post_id)) {
        wp_send_json_error(array('message' => __('Unable to publish post. Please try again.', 'nymia')));
    }

    if (!empty($_FILES['image']) && isset($_FILES['image']['tmp_name']) && $_FILES['image']['tmp_name']) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $attachment_id = media_handle_upload('image', $post_id);
        if (!is_wp_error($attachment_id)) {
            set_post_thumbnail($post_id, $attachment_id);
            update_post_meta($post_id, '_nymia_social_image_url', wp_get_attachment_url($attachment_id));
        }
    }

    wp_send_json_success(nymia_prepare_social_post_payload(get_post($post_id)));
}
add_action('wp_ajax_nymia_submit_text_post', 'nymia_submit_social_post');

function nymia_fetch_social_posts() {
    // Only allow logged-in users to fetch posts
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to view posts.', 'nymia')), 401);
    }
    
    $limit = isset($_POST['limit']) ? intval($_POST['limit']) : 10;
    wp_send_json_success(array('posts' => nymia_get_recent_social_posts($limit)));
}
add_action('wp_ajax_nymia_fetch_text_posts', 'nymia_fetch_social_posts');
// Removed wp_ajax_nopriv - posts are only for logged-in users

// ==========================================
// EDIT SOCIAL POST
// ==========================================
function nymia_edit_social_post() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to edit a post.', 'nymia')), 401);
    }

    check_ajax_referer('nymia_text_post', 'nonce');

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    if (!$post_id) {
        wp_send_json_error(array('message' => __('Invalid post ID.', 'nymia')));
    }

    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'nymia_social_post') {
        wp_send_json_error(array('message' => __('Post not found.', 'nymia')));
    }

    // Check if user owns the post
    if (intval($post->post_author) !== get_current_user_id() && !current_user_can('edit_others_posts')) {
        wp_send_json_error(array('message' => __('You do not have permission to edit this post.', 'nymia')), 403);
    }

    $title = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
    $description = isset($_POST['description']) ? wp_kses_post(wp_unslash($_POST['description'])) : '';

    if ($title === '') {
        wp_send_json_error(array('message' => __('Please enter a title.', 'nymia')));
    }
    if (trim(strip_tags($description)) === '') {
        wp_send_json_error(array('message' => __('Please enter a description.', 'nymia')));
    }

    $update_result = wp_update_post(array(
        'ID' => $post_id,
        'post_title' => mb_substr($title, 0, 140),
        'post_content' => mb_substr($description, 0, 5000),
    ), true);

    if (is_wp_error($update_result)) {
        wp_send_json_error(array('message' => __('Unable to update post. Please try again.', 'nymia')));
    }

    // Handle image upload if provided
    if (!empty($_FILES['image']) && isset($_FILES['image']['tmp_name']) && $_FILES['image']['tmp_name']) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $attachment_id = media_handle_upload('image', $post_id);
        if (!is_wp_error($attachment_id)) {
            set_post_thumbnail($post_id, $attachment_id);
            update_post_meta($post_id, '_nymia_social_image_url', wp_get_attachment_url($attachment_id));
        }
    }

    wp_send_json_success(nymia_prepare_social_post_payload(get_post($post_id)));
}
add_action('wp_ajax_nymia_edit_text_post', 'nymia_edit_social_post');

// ==========================================
// DELETE SOCIAL POST
// ==========================================
function nymia_delete_social_post() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to delete a post.', 'nymia')), 401);
    }

    check_ajax_referer('nymia_text_post', 'nonce');

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    if (!$post_id) {
        wp_send_json_error(array('message' => __('Invalid post ID.', 'nymia')));
    }

    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'nymia_social_post') {
        wp_send_json_error(array('message' => __('Post not found.', 'nymia')));
    }

    // Check if user owns the post
    if (intval($post->post_author) !== get_current_user_id() && !current_user_can('delete_others_posts')) {
        wp_send_json_error(array('message' => __('You do not have permission to delete this post.', 'nymia')), 403);
    }

    $result = wp_delete_post($post_id, true);

    if (!$result) {
        wp_send_json_error(array('message' => __('Unable to delete post. Please try again.', 'nymia')));
    }

    wp_send_json_success(array('message' => __('Post deleted successfully.', 'nymia')));
}
add_action('wp_ajax_nymia_delete_text_post', 'nymia_delete_social_post');

// ==========================================
// GET SINGLE SOCIAL POST (for editing)
// ==========================================
function nymia_get_single_social_post() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in.', 'nymia')), 401);
    }

    check_ajax_referer('nymia_text_post', 'nonce');

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    if (!$post_id) {
        wp_send_json_error(array('message' => __('Invalid post ID.', 'nymia')));
    }

    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'nymia_social_post') {
        wp_send_json_error(array('message' => __('Post not found.', 'nymia')));
    }

    // Check if user owns the post
    if (intval($post->post_author) !== get_current_user_id() && !current_user_can('edit_others_posts')) {
        wp_send_json_error(array('message' => __('You do not have permission to view this post.', 'nymia')), 403);
    }

    wp_send_json_success(nymia_prepare_social_post_payload($post));
}
add_action('wp_ajax_nymia_get_single_post', 'nymia_get_single_social_post');

// ==========================================
// POST LIKES SYSTEM
// ==========================================
function nymia_toggle_post_like() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to like posts.', 'nymia')), 401);
    }

    check_ajax_referer('nymia_text_post', 'nonce');

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    if (!$post_id) {
        wp_send_json_error(array('message' => __('Invalid post ID.', 'nymia')));
    }

    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'nymia_social_post') {
        wp_send_json_error(array('message' => __('Post not found.', 'nymia')));
    }

    $user_id = get_current_user_id();
    $likes = get_post_meta($post_id, '_nymia_post_likes', true);
    $likes = is_array($likes) ? $likes : array();

    $is_liked = in_array($user_id, $likes);

    if ($is_liked) {
        // Unlike: remove user from likes
        $likes = array_values(array_filter($likes, function($id) use ($user_id) {
            return intval($id) !== $user_id;
        }));
        
        // REMOVE: Post from user's liked posts list (for smart suggestions)
        $user_liked_posts = get_user_meta($user_id, '_nymia_liked_posts', true);
        if (!is_array($user_liked_posts)) {
            $user_liked_posts = array();
        }
        $user_liked_posts = array_values(array_filter($user_liked_posts, function($id) use ($post_id) {
            return intval($id) !== $post_id;
        }));
        update_user_meta($user_id, '_nymia_liked_posts', $user_liked_posts);
    } else {
        // Like: add user to likes
        if (!in_array($user_id, $likes)) {
            $likes[] = $user_id;
        }
        
        // ADD: Post to user's liked posts list (for smart suggestions)
        $user_liked_posts = get_user_meta($user_id, '_nymia_liked_posts', true);
        if (!is_array($user_liked_posts)) {
            $user_liked_posts = array();
        }
        if (!in_array($post_id, $user_liked_posts)) {
            $user_liked_posts[] = $post_id;
            // Limit to last 100 liked posts to prevent bloat
            if (count($user_liked_posts) > 100) {
                $user_liked_posts = array_slice($user_liked_posts, -100);
            }
            update_user_meta($user_id, '_nymia_liked_posts', $user_liked_posts);
        }
    }

    update_post_meta($post_id, '_nymia_post_likes', $likes);
    
    // Send notification to post author if liked (not if unliked)
    if (!$is_liked) {
        $post_author_id = intval($post->post_author);
        if ($post_author_id !== $user_id && function_exists('nymia_create_notification')) {
            $post_title = get_the_title($post_id);
            $actor = get_userdata($user_id);
            $actor_name = $actor ? ($actor->display_name ?: $actor->user_login) : __('Someone', 'nymia');
            $single_post_page = get_page_by_path('single-post');
            $post_link = $single_post_page ? get_permalink($single_post_page) : home_url('/single-post/');
            $post_link = add_query_arg('post_id', $post_id, $post_link);
            nymia_create_notification(
                $post_author_id,
                'post_like',
                sprintf(__('%s liked your post "%s"', 'nymia'), $actor_name, $post_title),
                $post_link,
                $user_id
            );
        }
    }

    wp_send_json_success(array(
        'like_count' => count($likes),
        'is_liked' => !$is_liked,
    ));
}
add_action('wp_ajax_nymia_toggle_post_like', 'nymia_toggle_post_like');

// ==========================================
// POST COMMENTS SYSTEM
// ==========================================
function nymia_get_post_comments() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to view comments.', 'nymia')), 401);
    }

    check_ajax_referer('nymia_text_post', 'nonce');

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    if (!$post_id) {
        wp_send_json_error(array('message' => __('Invalid post ID.', 'nymia')));
    }

    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'nymia_social_post') {
        wp_send_json_error(array('message' => __('Post not found.', 'nymia')));
    }

    $comments = get_post_meta($post_id, '_nymia_post_comments', true);
    $comments = is_array($comments) ? $comments : array();

    // Sort by timestamp (newest first)
    usort($comments, function($a, $b) {
        $time_a = isset($a['timestamp']) ? strtotime($a['timestamp']) : 0;
        $time_b = isset($b['timestamp']) ? strtotime($b['timestamp']) : 0;
        return $time_b <=> $time_a;
    });

    $formatted_comments = array();
    foreach ($comments as $comment) {
        $comment_user_id = isset($comment['user_id']) ? intval($comment['user_id']) : 0;
        $comment_user = $comment_user_id ? get_userdata($comment_user_id) : null;
        $display_name = $comment_user ? ($comment_user->display_name ?: $comment_user->user_login) : __('User', 'nymia');
        $username = $comment_user ? '@' . $comment_user->user_login : '@user';
        
        $avatar = get_template_directory_uri() . '/assets/images/profile.png';
        if ($comment_user_id) {
            $custom_avatar = get_user_meta($comment_user_id, 'custom_avatar', true);
            $avatar = $custom_avatar ?: get_avatar_url($comment_user_id, array('size' => 64));
        }

        // Get comment likes
        $comment_likes = isset($comment['likes']) && is_array($comment['likes']) ? $comment['likes'] : array();
        $current_user_id = get_current_user_id();
        $is_comment_liked = $current_user_id > 0 && in_array($current_user_id, $comment_likes);

        // Get replies
        $replies = isset($comment['replies']) && is_array($comment['replies']) ? $comment['replies'] : array();
        $formatted_replies = array();
        foreach ($replies as $reply) {
            $reply_user_id = isset($reply['user_id']) ? intval($reply['user_id']) : 0;
            $reply_user = $reply_user_id ? get_userdata($reply_user_id) : null;
            $reply_display_name = $reply_user ? ($reply_user->display_name ?: $reply_user->user_login) : __('User', 'nymia');
            $reply_username = $reply_user ? '@' . $reply_user->user_login : '@user';
            
            $reply_avatar = get_template_directory_uri() . '/assets/images/profile.png';
            if ($reply_user_id) {
                $reply_custom_avatar = get_user_meta($reply_user_id, 'custom_avatar', true);
                $reply_avatar = $reply_custom_avatar ?: get_avatar_url($reply_user_id, array('size' => 64));
            }

            // Get reply likes
            $reply_likes = isset($reply['likes']) && is_array($reply['likes']) ? $reply['likes'] : array();
            $is_reply_liked = $current_user_id > 0 && in_array($current_user_id, $reply_likes);

            $formatted_replies[] = array(
                'id' => isset($reply['id']) ? $reply['id'] : '',
                'user_id' => $reply_user_id,
                'author_name' => $reply_display_name,
                'author_username' => $reply_username,
                'avatar' => $avatar,
                'content' => isset($reply['content']) ? $reply['content'] : '',
                'timestamp' => isset($reply['timestamp']) ? $reply['timestamp'] : '',
                'time_ago' => isset($reply['timestamp']) ? human_time_diff(strtotime($reply['timestamp']), current_time('timestamp')) . ' ' . __('ago', 'nymia') : '',
                'like_count' => count($reply_likes),
                'is_liked' => $is_reply_liked,
            );
        }

        $formatted_comments[] = array(
            'id' => isset($comment['id']) ? $comment['id'] : '',
            'user_id' => $comment_user_id,
            'author_name' => $display_name,
            'author_username' => $username,
            'avatar' => $avatar,
            'content' => isset($comment['content']) ? $comment['content'] : '',
            'timestamp' => isset($comment['timestamp']) ? $comment['timestamp'] : '',
            'time_ago' => isset($comment['timestamp']) ? human_time_diff(strtotime($comment['timestamp']), current_time('timestamp')) . ' ' . __('ago', 'nymia') : '',
            'like_count' => count($comment_likes),
            'is_liked' => $is_comment_liked,
            'replies' => $formatted_replies,
        );
    }

    wp_send_json_success(array('comments' => $formatted_comments));
}
add_action('wp_ajax_nymia_get_post_comments', 'nymia_get_post_comments');

function nymia_submit_post_comment() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to comment.', 'nymia')), 401);
    }

    check_ajax_referer('nymia_text_post', 'nonce');

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $content = isset($_POST['content']) ? sanitize_textarea_field(wp_unslash($_POST['content'])) : '';
    $parent_comment_id = isset($_POST['parent_comment_id']) ? sanitize_text_field(wp_unslash($_POST['parent_comment_id'])) : '';

    if (!$post_id) {
        wp_send_json_error(array('message' => __('Invalid post ID.', 'nymia')));
    }

    if (trim($content) === '') {
        wp_send_json_error(array('message' => __('Please enter a comment.', 'nymia')));
    }

    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'nymia_social_post') {
        wp_send_json_error(array('message' => __('Post not found.', 'nymia')));
    }

    $user_id = get_current_user_id();
    $comments = get_post_meta($post_id, '_nymia_post_comments', true);
    $comments = is_array($comments) ? $comments : array();

    $new_comment = array(
        'id' => uniqid('comment_'),
        'user_id' => $user_id,
        'content' => mb_substr($content, 0, 2000),
        'timestamp' => current_time('mysql'),
        'likes' => array(),
        'replies' => array(),
    );

    if ($parent_comment_id) {
        // This is a reply to a comment
        foreach ($comments as $index => $comment) {
            if (isset($comment['id']) && $comment['id'] === $parent_comment_id) {
                if (!isset($comments[$index]['replies'])) {
                    $comments[$index]['replies'] = array();
                }
                $comments[$index]['replies'][] = $new_comment;
                
                // Send notification to comment author
                $comment_author_id = isset($comment['user_id']) ? intval($comment['user_id']) : 0;
                if ($comment_author_id !== $user_id && function_exists('nymia_create_notification')) {
                    $actor = get_userdata($user_id);
                    $actor_name = $actor ? ($actor->display_name ?: $actor->user_login) : __('Someone', 'nymia');
                    $single_post_page = get_page_by_path('single-post');
                    $post_link = $single_post_page ? get_permalink($single_post_page) : home_url('/single-post/');
                    $post_link = add_query_arg('post_id', $post_id, $post_link);
                    nymia_create_notification(
                        $comment_author_id,
                        'comment_reply',
                        sprintf(__('%s replied to your comment', 'nymia'), $actor_name),
                        $post_link,
                        $user_id
                    );
                }
                break;
            }
        }
    } else {
        // This is a top-level comment
        $comments[] = $new_comment;
        
        // Send notification to post author
        $post_author_id = intval($post->post_author);
        if ($post_author_id !== $user_id && function_exists('nymia_create_notification')) {
            $actor = get_userdata($user_id);
            $actor_name = $actor ? ($actor->display_name ?: $actor->user_login) : __('Someone', 'nymia');
            $post_title = get_the_title($post_id);
            $single_post_page = get_page_by_path('single-post');
            $post_link = $single_post_page ? get_permalink($single_post_page) : home_url('/single-post/');
            $post_link = add_query_arg('post_id', $post_id, $post_link);
            nymia_create_notification(
                $post_author_id,
                'post_comment',
                sprintf(__('%s commented on your post "%s"', 'nymia'), $actor_name, $post_title),
                $post_link,
                $user_id
            );
        }
    }

    update_post_meta($post_id, '_nymia_post_comments', $comments);

    // Return formatted comment
    $user = get_userdata($user_id);
    $display_name = $user ? ($user->display_name ?: $user->user_login) : __('User', 'nymia');
    $username = $user ? '@' . $user->user_login : '@user';
    $avatar = get_template_directory_uri() . '/assets/images/profile.png';
    $custom_avatar = get_user_meta($user_id, 'custom_avatar', true);
    $avatar = $custom_avatar ?: get_avatar_url($user_id, array('size' => 64));

    wp_send_json_success(array(
        'comment' => array(
            'id' => $new_comment['id'],
            'user_id' => $user_id,
            'author_name' => $display_name,
            'author_username' => $username,
            'avatar' => $avatar,
            'content' => $new_comment['content'],
            'timestamp' => $new_comment['timestamp'],
            'time_ago' => human_time_diff(strtotime($new_comment['timestamp']), current_time('timestamp')) . ' ' . __('ago', 'nymia'),
            'like_count' => 0,
            'is_liked' => false,
            'replies' => array(),
        ),
        'parent_id' => $parent_comment_id,
    ));
}
add_action('wp_ajax_nymia_submit_post_comment', 'nymia_submit_post_comment');

function nymia_toggle_comment_like() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to like comments.', 'nymia')), 401);
    }

    check_ajax_referer('nymia_text_post', 'nonce');

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $comment_id = isset($_POST['comment_id']) ? sanitize_text_field(wp_unslash($_POST['comment_id'])) : '';
    $is_reply = isset($_POST['is_reply']) ? (bool)$_POST['is_reply'] : false;
    $parent_comment_id = isset($_POST['parent_comment_id']) ? sanitize_text_field(wp_unslash($_POST['parent_comment_id'])) : '';

    if (!$post_id || !$comment_id) {
        wp_send_json_error(array('message' => __('Invalid request.', 'nymia')));
    }

    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'nymia_social_post') {
        wp_send_json_error(array('message' => __('Post not found.', 'nymia')));
    }

    $user_id = get_current_user_id();
    $comments = get_post_meta($post_id, '_nymia_post_comments', true);
    $comments = is_array($comments) ? $comments : array();

    $found = false;
    foreach ($comments as $index => $comment) {
        if ($is_reply && isset($comment['id']) && $comment['id'] === $parent_comment_id) {
            // Handle reply like
            if (isset($comment['replies']) && is_array($comment['replies'])) {
                foreach ($comment['replies'] as $reply_index => $reply) {
                    if (isset($reply['id']) && $reply['id'] === $comment_id) {
                        $reply_likes = isset($reply['likes']) && is_array($reply['likes']) ? $reply['likes'] : array();
                        $is_liked = in_array($user_id, $reply_likes);
                        
                        if ($is_liked) {
                            $reply_likes = array_values(array_filter($reply_likes, function($id) use ($user_id) {
                                return intval($id) !== $user_id;
                            }));
                        } else {
                            if (!in_array($user_id, $reply_likes)) {
                                $reply_likes[] = $user_id;
                            }
                        }
                        
                        $comments[$index]['replies'][$reply_index]['likes'] = $reply_likes;
                        update_post_meta($post_id, '_nymia_post_comments', $comments);
                        
                        wp_send_json_success(array(
                            'like_count' => count($reply_likes),
                            'is_liked' => !$is_liked,
                        ));
                        return;
                    }
                }
            }
        } elseif (!$is_reply && isset($comment['id']) && $comment['id'] === $comment_id) {
            // Handle comment like
            $comment_likes = isset($comment['likes']) && is_array($comment['likes']) ? $comment['likes'] : array();
            $is_liked = in_array($user_id, $comment_likes);
            
            if ($is_liked) {
                $comment_likes = array_values(array_filter($comment_likes, function($id) use ($user_id) {
                    return intval($id) !== $user_id;
                }));
            } else {
                if (!in_array($user_id, $comment_likes)) {
                    $comment_likes[] = $user_id;
                }
            }
            
            $comments[$index]['likes'] = $comment_likes;
            update_post_meta($post_id, '_nymia_post_comments', $comments);
            
            wp_send_json_success(array(
                'like_count' => count($comment_likes),
                'is_liked' => !$is_liked,
            ));
            return;
        }
    }

    wp_send_json_error(array('message' => __('Comment not found.', 'nymia')));
}
add_action('wp_ajax_nymia_toggle_comment_like', 'nymia_toggle_comment_like');

function nymia_get_dashboard_recents() {
    $recents = array();

    // Get ALL Recent Ebooks (don't limit yet - we'll sort and limit after combining)
    if (function_exists('nymia_get_all_ebooks')) {
        $ebooks = nymia_get_all_ebooks();
        $ebooks = is_array($ebooks) ? $ebooks : array();
        foreach ($ebooks as $ebook) {
            $image = !empty($ebook['thumbnail']) ? $ebook['thumbnail'] : (!empty($ebook['image']) ? $ebook['image'] : (get_template_directory_uri() . '/assets/images/ebook-placeholder.jpg'));
            $author_name = !empty($ebook['author']) ? $ebook['author'] : 'Unknown Author';

            // Resolve author -> avatar and username
            $avatar = get_template_directory_uri() . '/assets/images/profile.png';
            $username = '@' . strtolower(str_replace(' ', '', $author_name));
            $user = null;
            if (!empty($ebook['user_id'])) {
                $user = get_user_by('id', intval($ebook['user_id']));
            }
            if (!$user && !empty($author_name)) {
                $user = get_user_by('display_name', $author_name);
                if (!$user) {
                    $query = new WP_User_Query(array(
                        'search' => '*' . esc_attr($author_name) . '*',
                        'search_columns' => array('display_name', 'user_login', 'user_nicename'),
                        'number' => 1,
                    ));
                    $results = $query->get_results();
                    if (!empty($results)) { $user = $results[0]; }
                }
            }
            if ($user) {
                $custom_avatar = get_user_meta($user->ID, 'custom_avatar', true);
                $avatar = $custom_avatar ?: get_avatar_url($user->ID, array('size' => 150));
                $username = '@' . $user->user_login;
            }

            $ebook_date = !empty($ebook['date']) ? strtotime($ebook['date']) : time();
            
            $recents[] = array(
                'id' => !empty($ebook['id']) ? $ebook['id'] : 0,
                'image' => $image,
                'avatar' => $avatar,
                'name' => !empty($ebook['title']) ? $ebook['title'] : 'Untitled Ebook',
                'username' => $username,
                'badge' => 'Read Book',
                '_date' => $ebook_date,
            );
        }
    }

    // Get ALL Recent Audio uploads (don't limit yet)
    // Filter to only show audio from authors and administrators, exclude subscribers
    $all_audio = get_transient('nymia_all_audio');
    if ($all_audio && is_array($all_audio)) {
        foreach ($all_audio as $audio) {
            $user_id = isset($audio['user_id']) ? intval($audio['user_id']) : 0;
            
            // Skip if user is not an author or administrator
            if ($user_id > 0) {
                $user = get_user_by('id', $user_id);
                if (!$user || (!user_can($user_id, 'administrator') && !user_can($user_id, 'author'))) {
                    continue; // Skip subscribers and other roles
                }
            }
            
            $avatar = get_template_directory_uri() . '/assets/images/profile.png';
            $username = '@creator';
            if ($user_id) {
                $custom_avatar = get_user_meta($user_id, 'custom_avatar', true);
                $avatar = $custom_avatar ?: get_avatar_url($user_id, array('size' => 150));
                $u = get_user_by('id', $user_id);
                if ($u) { $username = '@' . $u->user_login; }
            }
            $cover_image = isset($audio['cover_image']) ? $audio['cover_image'] : '';
            $cover_image = nymia_normalize_media_url($cover_image);
            if (empty($cover_image) && !empty($audio['id'])) {
                $meta_cover = get_post_meta($audio['id'], '_nymia_audio_cover_image', true);
                $cover_image = nymia_normalize_media_url($meta_cover);
            }
            if (empty($cover_image) && $user_id) {
                $user_cover = get_user_meta($user_id, 'cover_image', true);
                $cover_image = nymia_normalize_media_url($user_cover);
            }
            if (empty($cover_image)) {
                $cover_image = get_template_directory_uri() . '/assets/images/audio-placeholder.jpg';
            }

            $audio_date = !empty($audio['date']) ? strtotime($audio['date']) : time();
            $audio_url = !empty($audio['url']) ? $audio['url'] : '';
            
            // Get unique audio track ID - CRITICAL for unique URLs
            $audio_track_id = 0;
            if (!empty($audio['id'])) {
                // The ID field is the unique identifier for each audio track
                $audio_track_id = intval($audio['id']);
            }
            
            $recents[] = array(
                'id' => $user_id, // Creator user ID
                'image' => $cover_image,
                'avatar' => $avatar,
                'name' => !empty($audio['title']) ? $audio['title'] : 'New Audio',
                'username' => $username,
                'badge' => 'Audio',
                '_date' => $audio_date,
                '_audio_url' => $audio_url, // For duplicate detection
                'audio_id' => $audio_track_id, // UNIQUE track ID for each audio post - IMPORTANT!
            );
        }
    }

    // Recent Audio Creators - add only their most recent audio upload (not the creator itself)
    // Filter to only show authors and administrators, exclude subscribers
    if (function_exists('nymia_get_all_creators_with_audio')) {
        $creators = nymia_get_all_creators_with_audio();
        $creators = is_array($creators) ? $creators : array();
        
        // Filter creators to only include 'author' or 'administrator' roles
        $creators = array_filter($creators, function($creator) {
            $creator_id = isset($creator['user_id']) ? intval($creator['user_id']) : 0;
            if (!$creator_id) return false;
            $user = get_user_by('id', $creator_id);
            if (!$user) return false;
            return user_can($creator_id, 'administrator') || user_can($creator_id, 'author');
        });
        
        foreach ($creators as $creator) {
            // Only add the most recent audio from each creator
            if (!empty($creator['audio_files']) && is_array($creator['audio_files'])) {
                $latest = $creator['audio_files'][0]; // Most recent is first
                if (empty($latest)) continue;
                
                $creator_id = isset($creator['user_id']) ? intval($creator['user_id']) : 0;
                $display_name = isset($creator['display_name']) ? $creator['display_name'] : (isset($creator['name']) ? $creator['name'] : 'Creator');

                $avatar = get_template_directory_uri() . '/assets/images/profile.png';
                if ($creator_id) {
                    $custom_avatar = get_user_meta($creator_id, 'custom_avatar', true);
                    $avatar = $custom_avatar ?: get_avatar_url($creator_id, array('size' => 150));
                }
                $username = '@' . strtolower(str_replace(' ', '', $display_name));
                $u = $creator_id ? get_user_by('id', $creator_id) : null;
                if ($u) { $username = '@' . $u->user_login; }

                $image = !empty($latest['cover_image']) ? nymia_normalize_media_url($latest['cover_image']) : '';
                if (empty($image)) {
                    $image = get_template_directory_uri() . '/assets/images/audio-placeholder.jpg';
                }
                $latest_date_ts = !empty($latest['date']) ? strtotime($latest['date']) : (time() - 86400); // Default to yesterday if no date

                // Only add if not already added from all_audio transient (avoid duplicates)
                $audio_url = !empty($latest['url']) ? $latest['url'] : '';
                $is_duplicate = false;
                if (!empty($audio_url)) {
                    foreach ($recents as $existing) {
                        if (isset($existing['_audio_url']) && $existing['_audio_url'] === $audio_url) {
                            $is_duplicate = true;
                            break;
                        }
                    }
                }

                if (!$is_duplicate) {
                    // Get audio track ID - try multiple fields with priority
                    $audio_track_id = 0;
                    
                    // Priority 1: Direct ID from latest audio entry
                    if (!empty($latest['id'])) {
                        $audio_track_id = intval($latest['id']);
                    }
                    // Priority 2: post_id as fallback
                    elseif (!empty($latest['post_id'])) {
                        $audio_track_id = intval($latest['post_id']);
                    }
                    // Priority 3: Search in user's audio transient by URL match
                    if ($audio_track_id <= 0 && !empty($audio_url) && $creator_id > 0) {
                        $user_audio = get_transient('nymia_user_audio_' . $creator_id);
                        if ($user_audio && is_array($user_audio)) {
                            foreach ($user_audio as $audio_item) {
                                if (isset($audio_item['url']) && $audio_item['url'] === $audio_url) {
                                    // Prefer 'id' field, but accept 'post_id' or attachment ID
                                    if (isset($audio_item['id']) && intval($audio_item['id']) > 0) {
                                        $audio_track_id = intval($audio_item['id']);
                                    } elseif (isset($audio_item['post_id']) && intval($audio_item['post_id']) > 0) {
                                        $audio_track_id = intval($audio_item['post_id']);
                                    }
                                    break;
                                }
                            }
                        }
                    }
                    // Priority 4: Search in global all_audio transient
                    if ($audio_track_id <= 0 && !empty($audio_url)) {
                        $all_audio = get_transient('nymia_all_audio');
                        if ($all_audio && is_array($all_audio)) {
                            foreach ($all_audio as $audio_item) {
                                if (isset($audio_item['url']) && $audio_item['url'] === $audio_url) {
                                    if (isset($audio_item['id']) && intval($audio_item['id']) > 0) {
                                        $audio_track_id = intval($audio_item['id']);
                                    } elseif (isset($audio_item['post_id']) && intval($audio_item['post_id']) > 0) {
                                        $audio_track_id = intval($audio_item['post_id']);
                                    }
                                    break;
                                }
                            }
                        }
                    }
                    
                    // Store audio_id - CRITICAL for unique URLs per audio post
                    // Each audio post MUST have a unique track ID
                    $recents[] = array(
                        'id' => $creator_id, // Creator user ID (same for all tracks by same creator)
                        'image' => $image,
                        'avatar' => $avatar,
                        'name' => !empty($latest['title']) ? $latest['title'] : $display_name,
                        'username' => $username,
                        'badge' => 'Audio',
                        '_date' => $latest_date_ts,
                        '_audio_url' => $audio_url, // For duplicate detection and fallback lookup
                        'audio_id' => $audio_track_id, // UNIQUE track ID - different for each audio post!
                    );
                }
            }
        }
    }

    // Include latest social posts
    $social_posts = nymia_get_recent_social_posts(6);
    if (!empty($social_posts)) {
        foreach ($social_posts as $post) {
            $recents[] = array(
                'id' => $post['id'],
                'image' => !empty($post['image']) ? $post['image'] : $post['background'],
                'avatar' => $post['avatar'],
                'name' => $post['title'],
                'username' => $post['author_username'],
                'badge' => 'Post',
                '_date' => !empty($post['date']) ? strtotime($post['date']) : time(),
                '_post_id' => $post['id'],
            );
        }
    }

    // Sort by date desc (most recent first) and limit to 9 most recent items
    usort($recents, function($a, $b) {
        $date_a = $a['_date'] ?? 0;
        $date_b = $b['_date'] ?? 0;
        return $date_b <=> $date_a; // Descending order (newest first)
    });
    
    // Get only the 9 most recently added items
    $recents = array_slice($recents, 0, 9);

    // Remove internal fields
    foreach ($recents as &$r) { 
        unset($r['_date']); 
        unset($r['_audio_url']);
    }
    unset($r);

    return $recents;
}

function nymia_get_dashboard_data() {
    return array(
        'recent_content' => nymia_get_dashboard_recents(),
        'live_audio_streaming' => array(
            array(
                'id' => 1,
                'image' => 'https://images.unsplash.com/photo-1531746020798-e6953c6e8e04?w=400&h=500&fit=crop',
                'avatar' => 'https://api.dicebear.com/7.x/avataaars/svg?seed=Alex',
                'name' => 'Kimberly',
                'username' => '@c.a.glasser',
            ),
            array(
                'id' => 2,
                'image' => 'https://images.unsplash.com/photo-1529626455594-4ff0802cfb7e?w=400&h=500&fit=crop',
                'avatar' => 'https://api.dicebear.com/7.x/avataaars/svg?seed=Jessica',
                'name' => 'Kimberly',
                'username' => '@c.a.glasser',
            ),
            array(
                'id' => 3,
                'image' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=400&h=500&fit=crop',
                'avatar' => 'https://api.dicebear.com/7.x/avataaars/svg?seed=Michael',
                'name' => 'Kimberly',
                'username' => '@c.a.glasser',
            ),
            array(
                'id' => 4,
                'image' => 'https://images.unsplash.com/photo-1517841905240-472988babdf9?w=400&h=500&fit=crop',
                'avatar' => 'https://api.dicebear.com/7.x/avataaars/svg?seed=Lisa',
                'name' => 'Kimberly',
                'username' => '@c.a.glasser',
            ),
            array(
                'id' => 5,
                'image' => 'https://images.unsplash.com/photo-1488426862026-3ee34a7d66df?w=400&h=500&fit=crop',
                'avatar' => 'https://api.dicebear.com/7.x/avataaars/svg?seed=David',
                'name' => 'Kimberly',
                'username' => '@c.a.glasser',
            ),
        ),
        'audio_books' => nymia_get_dashboard_ebooks(),
        'suggestions' => nymia_get_real_user_suggestions(),
    );
} // END: nymia_get_dashboard_data()

/**
 * THEME ACTIVATION HOOK
 * ---------------------
 * Runs when theme is activated - creates pages and flushes rewrite rules
 * Hooks into: after_switch_theme
 */
function nymia_theme_activation() {
    nymia_create_dashboard_page();
    flush_rewrite_rules();
} // END: nymia_theme_activation()
add_action('after_switch_theme', 'nymia_theme_activation');

/**
 * DEBUG INFORMATION
 * ------------------
 * Displays theme debug info when ?nymia_debug=1 is added to URL
 * Only visible to admin users
 * Hooks into: wp_head
 */
function nymia_debug_info() {
    if (current_user_can('manage_options') && isset($_GET['nymia_debug'])) {
        echo '<div style="background: #000; color: #fff; padding: 20px; margin: 20px; border-radius: 5px;">';
        echo '<h3>Aanur Theme Debug Info</h3>';
        echo '<p>Theme is active: ' . (in_array(wp_get_theme()->get('Name'), array('Aanur Theme', 'Nymia Theme'), true) ? 'Yes' : 'No') . '</p>';
        echo '<p>Dashboard page exists: ' . (get_page_by_path('dashboard') ? 'Yes' : 'No') . '</p>';
        echo '<p>Front page: ' . get_option('page_on_front') . '</p>';
        echo '<p>Show on front: ' . get_option('show_on_front') . '</p>';
        echo '</div>';
    }
} // END: nymia_debug_info()
add_action('wp_head', 'nymia_debug_info');

// ==========================================
// AUDIO UPLOAD HANDLER (AJAX)
// ==========================================
/**
 * HANDLE AUDIO UPLOAD VIA AJAX
 * -----------------------------
 * Processes audio file uploads from the "Create" page
 * Handles: MP3, WAV, OGG, M4A, FLAC formats
 * Saves files to: /wp-content/uploads/nymia-audio/
 * Hooks into: wp_ajax_nymia_upload_audio
 */
function nymia_handle_audio_upload() {
    // SECURITY: Verify nonce
    if (isset($_POST['nonce']) && !wp_verify_nonce($_POST['nonce'], 'nymia_audio_upload') && !wp_verify_nonce($_POST['nonce'], 'nymia_nonce')) {
        wp_send_json_error(array('message' => 'Security check failed'));
        return;
    }
    
    // CHECK: User must be logged in
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Please log in to upload audio'));
        return;
    }
    
    // VALIDATE: Check if file was uploaded
    if (!isset($_FILES['audio_file'])) {
        wp_send_json_error(array('message' => 'No file uploaded'));
        return;
    }
    
    // VALIDATE: Check for upload errors
    if ($_FILES['audio_file']['error'] !== UPLOAD_ERR_OK) {
        $error_msg = 'Upload error (Code: ' . $_FILES['audio_file']['error'] . ')';
        wp_send_json_error(array('message' => $error_msg));
        return;
    }

    // VALIDATE: Max file size (50MB)
    $max_size = 50 * 1024 * 1024;
    if (isset($_FILES['audio_file']['size']) && $_FILES['audio_file']['size'] > $max_size) {
        wp_send_json_error(array('message' => 'File size exceeds maximum limit of 50MB'));
        return;
    }
    
    // GET: Upload data from form
    $file = $_FILES['audio_file'];
    $title = sanitize_text_field($_POST['audio_title']);
    $paid_access = isset($_POST['audio_paid_access']) ? 'yes' : 'no';
    $price = floatval($_POST['audio_price']);
    $category = isset($_POST['audio_category']) ? sanitize_text_field($_POST['audio_category']) : '';
    $language = isset($_POST['audio_language']) ? sanitize_text_field($_POST['audio_language']) : '';
    
    // VALIDATE: Allowed file types
    $allowed_types = array('audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/x-wav', 'audio/wave', 'audio/ogg', 'audio/m4a', 'audio/flac');
    $file_type = wp_check_filetype($file['name']);
    $allowed_extensions = array('mp3', 'wav', 'ogg', 'm4a', 'flac', 'mp4', 'webm');
    
    if (!in_array($file['type'], $allowed_types) && !in_array($file_type['ext'], $allowed_extensions)) {
        wp_send_json_error(array('message' => 'Invalid file type. Please upload MP3, WAV, OGG, M4A, or FLAC'));
        return;
    }
    
    // PROCESS: Upload the audio file
    require_once(ABSPATH . 'wp-admin/includes/file.php');
    
    // CREATE: Upload directory if it doesn't exist
    $upload_dir = wp_upload_dir();
    $audio_dir = $upload_dir['basedir'] . '/nymia-audio';
    if (!file_exists($audio_dir)) {
        wp_mkdir_p($audio_dir);
    }
    
    // GENERATE: Unique filename to prevent overwrites
    $filename = wp_unique_filename($audio_dir, $file['name']);
    $destination = $audio_dir . '/' . $filename;
    
    // MOVE: Uploaded file to destination
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        wp_send_json_error(array('message' => 'Failed to move uploaded file'));
        return;
    }
    
    // CREATE: Upload array similar to wp_handle_upload
    $upload = array(
        'file' => $destination,
        'url' => $upload_dir['baseurl'] . '/nymia-audio/' . $filename,
        'type' => $file['type']
    );
    
    // PROCESS: Upload cover image if provided
    $cover_image_url = '';
    if (isset($_FILES['audio_cover_image']) && $_FILES['audio_cover_image']['error'] === UPLOAD_ERR_OK) {
        $cover_file = $_FILES['audio_cover_image'];
        
        // Validate image type
        $allowed_image_types = array('image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp');
        $cover_file_type = wp_check_filetype($cover_file['name']);
        $allowed_image_extensions = array('jpg', 'jpeg', 'png', 'gif', 'webp');
        
        if (in_array($cover_file['type'], $allowed_image_types) || in_array($cover_file_type['ext'], $allowed_image_extensions)) {
            // CREATE: Upload directory for cover images
            $cover_dir = $upload_dir['basedir'] . '/nymia-audio-covers';
            if (!file_exists($cover_dir)) {
                wp_mkdir_p($cover_dir);
            }
            
            // GENERATE: Unique filename for cover image
            $cover_filename = wp_unique_filename($cover_dir, $cover_file['name']);
            $cover_destination = $cover_dir . '/' . $cover_filename;
            
            // MOVE: Cover image to destination
            if (move_uploaded_file($cover_file['tmp_name'], $cover_destination)) {
                $cover_image_url = $upload_dir['baseurl'] . '/nymia-audio-covers/' . $cover_filename;
            }
        }
    }
    
    // GENERATE: Unique attachment ID (demo purposes)
    $attach_id = time() . rand(1000, 9999);
    
    // SAVE: Custom metadata
    update_post_meta($attach_id, '_nymia_audio_paid_access', $paid_access);
    update_post_meta($attach_id, '_nymia_audio_price', $price);
    update_post_meta($attach_id, '_nymia_audio_duration', 0); // Calculated later
    update_post_meta($attach_id, '_nymia_audio_category', $category);
    update_post_meta($attach_id, '_nymia_audio_language', $language);
    update_post_meta($attach_id, '_nymia_audio_owner', $user_id);
    update_post_meta($attach_id, '_nymia_audio_rating_sum', 0);
    update_post_meta($attach_id, '_nymia_audio_rating_count', 0);
    if (!empty($cover_image_url)) {
        update_post_meta($attach_id, '_nymia_audio_cover_image', $cover_image_url);
    }
    
    // STORE: In user's audio collection (using transients)
    $user_id = get_current_user_id();
    if (!$user_id) {
        $user_id = 0; // Guest users
    }
    
    $audio_posts = get_transient('nymia_user_audio_' . $user_id);
    if (!$audio_posts) {
        $audio_posts = array();
    }
    
    // GET: Author name
    $author_name = 'Guest User';
    if (is_user_logged_in()) {
        $current_user = wp_get_current_user();
        $author_name = $current_user->display_name;
    }
    
    // CREATE: Audio post data structure
    $audio_post = array(
        'id' => $attach_id,
        'title' => $title,
        'url' => $upload['url'],
        'filename' => basename($upload['file']),
        'duration' => '0:00',
        'author' => $author_name,
        'category' => !empty($category) ? $category : 'New Upload',
        'language' => $language,
        'rating' => 0,
        'review_count' => 0,
        'views' => 0,
        'date' => current_time('mysql'),
        'paid_access' => $paid_access,
        'price' => $price,
        'cover_image' => $cover_image_url,
        'user_id' => $user_id,
    );
    
    // ADD: New audio to beginning of array
    array_unshift($audio_posts, $audio_post);
    
    // LIMIT: Keep only last 10 uploads
    $audio_posts = array_slice($audio_posts, 0, 10);
    
    // SAVE: To transient (30 day expiry)
    set_transient('nymia_user_audio_' . $user_id, $audio_posts, 30 * DAY_IN_SECONDS);
    
    // UPDATE: Global all audio transient
    $all_audio = get_transient('nymia_all_audio');
    if (!$all_audio) {
        $all_audio = array();
    }
    array_unshift($all_audio, $audio_post);
    // LIMIT: Keep only last 100 audio files in global list
    $all_audio = array_slice($all_audio, 0, 100);
    set_transient('nymia_all_audio', $all_audio, 30 * DAY_IN_SECONDS);
    
    // RETURN: Success response
    wp_send_json_success(array(
        'message' => 'Audio uploaded successfully',
        'audio' => $audio_post
    ));
} // END: nymia_handle_audio_upload()
add_action('wp_ajax_nymia_upload_audio', 'nymia_handle_audio_upload');

/**
 * GET USER'S AUDIO POSTS
 * ----------------------
 * Retrieves all audio uploads for the current user
 * @return array User's audio posts
 */
function nymia_get_user_audio_posts() {
    $user_id = get_current_user_id();
    if (!$user_id) {
        $user_id = 0; // Use 0 for guest users
    }
    
    $audio_posts = get_transient('nymia_user_audio_' . $user_id);
    
    return $audio_posts ? $audio_posts : array();
} // END: nymia_get_user_audio_posts()

/**
 * Determine if the current viewer can access paid audio for a given creator.
 * Allows creators and privileged roles to bypass paywalls. Other viewers must purchase.
 *
 * @param int $creator_id Creator (author) user ID tied to the audio content.
 * @param int|null $user_id Optional override for user ID (defaults to current user).
 * @return bool
 */
function nymia_can_user_access_paid_audio($creator_id, $user_id = null) {
    $creator_id = intval($creator_id);
    if ($user_id === null) {
        $user_id = get_current_user_id();
    }
    $user_id = intval($user_id);

    $allow = false;

    if ($creator_id && $user_id && $creator_id === $user_id) {
        // Creators can always access their own paid audio
        $allow = true;
    } elseif ($user_id) {
        $user = wp_get_current_user();
        $roles = is_user_logged_in() ? (array) $user->roles : array();
        $privileged_roles = apply_filters('nymia_paid_audio_privileged_roles', array('administrator', 'editor', 'author', 'shop_manager'));
        if (!empty(array_intersect($privileged_roles, $roles))) {
            $allow = true;
        }
    }

    /**
     * Filter: allow plugins/integrations to unlock paid audio access (e.g. after purchase).
     */
    return apply_filters('nymia_user_can_access_paid_audio', $allow, $user_id, $creator_id);
}

/**
 * Determine whether a creator has an approved KYC status.
 *
 * @param int $user_id
 * @return bool
 */
function nymia_is_creator_verified($user_id) {
    $user_id = intval($user_id);
    if (!$user_id) {
        return false;
    }

    if (!user_can($user_id, 'edit_posts')) {
        return false;
    }

    $status = get_user_meta($user_id, 'nymia_creator_kyc_status', true);
    return $status === 'approved';
}

/**
 * Get the markup for a verified creator badge.
 *
 * @param int $user_id
 * @param string|null $label Optional label text.
 * @param int    $user_id
 * @param string|null $label Optional label; defaults to none (icon-only).
 * @param string $extra_class Additional classes to append to badge element.
 *
 * @return string
 */
function nymia_get_creator_badge_markup($user_id, $label = null, $extra_class = '') {
    if (!nymia_is_creator_verified($user_id)) {
        return '';
    }

    $sr_label = __('Verified Creator', 'nymia');

    $icon_path = get_template_directory() . '/assets/images/blue.png';
    if (file_exists($icon_path)) {
        $icon_src = esc_url(get_template_directory_uri() . '/assets/images/blue.png');
    } else {
        $icon_svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><circle cx="12" cy="12" r="11" fill="#1D9BF0"/><path fill="#fff" d="M10.6 15.6 7.3 12.3 8.7 10.9 10.6 12.8 15.3 8.1 16.7 9.5z"/></svg>';
        $icon_src = 'data:image/svg+xml,' . rawurlencode($icon_svg);
    }

    $classes = 'nymia-creator-badge';
    if (!empty($extra_class)) {
        $classes .= ' ' . trim($extra_class);
    }

    $badge  = '<span class="' . esc_attr($classes) . '" role="img" aria-label="' . esc_attr($sr_label) . '" title="' . esc_attr($sr_label) . '">';
    $badge .= '<img src="' . esc_attr($icon_src) . '" alt="" />';
    $badge .= '<span class="screen-reader-text">' . esc_html($label !== null ? $label : $sr_label) . '</span>';
    $badge .= '</span>';

    /**
     * Filter the rendered creator badge markup.
     */
    return apply_filters('nymia_creator_badge_markup', $badge, $user_id, $label);
}

/**
 * INCREMENT AUDIO VIEWS (AJAX HANDLER)
 * Tracks when an audio file is played and increments view count
 */
function nymia_increment_audio_views_handler() {
    // Verify nonce (reuse the main ajax nonce used across uploads)
    check_ajax_referer('nymia_audio_upload', 'nonce');
    
    // Get parameters
    $creator_id = isset($_POST['creator_id']) ? intval($_POST['creator_id']) : 0;
    $audio_url = isset($_POST['audio_url']) ? esc_url_raw($_POST['audio_url']) : '';
    
    if (!$creator_id || !$audio_url) {
        wp_send_json_error(array('message' => 'Invalid parameters'));
        return;
    }
    
    // Get creator's audio posts
    $audio_posts = get_transient('nymia_user_audio_' . $creator_id);
    if (!$audio_posts || !is_array($audio_posts)) {
        wp_send_json_error(array('message' => 'No audio found'));
        return;
    }
    
    // Normalize target URL parts for robust matching
    $target_parts = wp_parse_url($audio_url);
    $target_path = isset($target_parts['path']) ? $target_parts['path'] : '';
    $target_file = $target_path ? wp_basename($target_path) : '';

    // Find and increment views for the matching audio file
    $updated = false;
    $total_views = 0;
    foreach ($audio_posts as &$audio_post) {
        $post_url = !empty($audio_post['url']) ? $audio_post['url'] : '';
        $is_match = false;
        if ($post_url) {
            // Exact match first
            if ($post_url === $audio_url) {
                $is_match = true;
            } else {
                // Fallback: compare by filename to avoid query string/cdn variations
                $post_parts = wp_parse_url($post_url);
                $post_path = isset($post_parts['path']) ? $post_parts['path'] : '';
                $post_file = $post_path ? wp_basename($post_path) : '';
                if ($target_file && $post_file && $target_file === $post_file) {
                    $is_match = true;
                }
            }
        }

        if ($is_match) {
            $audio_post['views'] = isset($audio_post['views']) ? intval($audio_post['views']) + 1 : 1;
            $updated = true;
        }
        $total_views += isset($audio_post['views']) ? intval($audio_post['views']) : 0;
    }
    unset($audio_post); // Release reference
    
    // Save updated audio posts back to transient
    if ($updated) {
        set_transient('nymia_user_audio_' . $creator_id, $audio_posts, 30 * DAY_IN_SECONDS);
        
        // Also update global all audio transient
        $all_audio = get_transient('nymia_all_audio');
        if ($all_audio && is_array($all_audio)) {
            foreach ($all_audio as &$global_audio) {
                if (isset($global_audio['user_id']) && $global_audio['user_id'] == $creator_id && !empty($global_audio['url'])) {
                    $post_url = $global_audio['url'];
                    $match = false;
                    if ($post_url === $audio_url) {
                        $match = true;
                    } else {
                        $post_parts = wp_parse_url($post_url);
                        $post_path = isset($post_parts['path']) ? $post_parts['path'] : '';
                        $post_file = $post_path ? wp_basename($post_path) : '';
                        if ($target_file && $post_file && $target_file === $post_file) {
                            $match = true;
                        }
                    }
                    if ($match) {
                        $global_audio['views'] = isset($global_audio['views']) ? intval($global_audio['views']) + 1 : 1;
                    }
                }
            }
            unset($global_audio);
            set_transient('nymia_all_audio', $all_audio, 30 * DAY_IN_SECONDS);
        }
    }
    
    // Format total views for display
    $views_formatted = $total_views >= 1000 ? round($total_views / 1000, 1) . 'k' : (string)$total_views;
    
    wp_send_json_success(array(
        'message' => 'Views updated',
        'total_views' => $total_views,
        'views_formatted' => $views_formatted
    ));
}
add_action('wp_ajax_nymia_increment_audio_views', 'nymia_increment_audio_views_handler');
add_action('wp_ajax_nopriv_nymia_increment_audio_views', 'nymia_increment_audio_views_handler');

// ==========================================
// AUDIO REVIEWS (RATINGS + COMMENTS)
// ==========================================
function nymia_get_audio_reviews($audio_id) {
    $reviews = get_post_meta($audio_id, '_nymia_audio_reviews', true);
    return is_array($reviews) ? $reviews : array();
}

function nymia_get_audio_owner_id($audio_id) {
    $owner = get_post_meta($audio_id, '_nymia_audio_owner', true);
    if ($owner) {
        return intval($owner);
    }

    $all_audio = get_transient('nymia_all_audio');
    if ($all_audio && is_array($all_audio)) {
        foreach ($all_audio as $audio) {
            if (isset($audio['id']) && intval($audio['id']) === intval($audio_id)) {
                $owner_id = isset($audio['user_id']) ? intval($audio['user_id']) : 0;
                if ($owner_id) {
                    update_post_meta($audio_id, '_nymia_audio_owner', $owner_id);
                }
                return $owner_id;
            }
        }
    }
    return 0;
}

/**
 * Ensure audio entries in transients carry the correct creator ID.
 */
function nymia_sync_audio_creator_reference($audio_id, $creator_id) {
    $audio_id = intval($audio_id);
    $creator_id = intval($creator_id);
    if (!$audio_id || !$creator_id) {
        return;
    }

    $all_audio = get_transient('nymia_all_audio');
    $updated_all = false;
    if ($all_audio && is_array($all_audio)) {
        foreach ($all_audio as &$audio_entry) {
            if (isset($audio_entry['id']) && intval($audio_entry['id']) === $audio_id) {
                if (!isset($audio_entry['user_id']) || intval($audio_entry['user_id']) !== $creator_id) {
                    $audio_entry['user_id'] = $creator_id;
                    $updated_all = true;
                }
                break;
            }
        }
        unset($audio_entry);
        if ($updated_all) {
            set_transient('nymia_all_audio', $all_audio, 30 * DAY_IN_SECONDS);
        }
    }

    $user_audio = get_transient('nymia_user_audio_' . $creator_id);
    $updated_user = false;
    if ($user_audio && is_array($user_audio)) {
        foreach ($user_audio as &$audio_entry) {
            if (isset($audio_entry['id']) && intval($audio_entry['id']) === $audio_id) {
                if (!isset($audio_entry['user_id']) || intval($audio_entry['user_id']) !== $creator_id) {
                    $audio_entry['user_id'] = $creator_id;
                    $updated_user = true;
                }
                break;
            }
        }
        unset($audio_entry);
        if ($updated_user) {
            set_transient('nymia_user_audio_' . $creator_id, $user_audio, 30 * DAY_IN_SECONDS);
        }
    }
}

function nymia_prepare_audio_reviews_payload($audio_id) {
    $reviews = nymia_get_audio_reviews($audio_id);
    $count = count($reviews);
    $average = 0;
    if ($count > 0) {
        $sum = 0;
        foreach ($reviews as $entry) {
            $sum += isset($entry['rating']) ? intval($entry['rating']) : 0;
        }
        $average = $sum > 0 ? round($sum / $count, 1) : 0;
    }

    $current_user_id = get_current_user_id();
    $formatted = array();
    foreach ($reviews as $entry) {
        $user_id = isset($entry['user_id']) ? intval($entry['user_id']) : 0;
        $display_name = isset($entry['display_name']) ? $entry['display_name'] : '';
        $user_avatar = get_template_directory_uri() . '/assets/images/profile.png';
        if ($user_id) {
            $user = get_userdata($user_id);
            if ($user) {
                $display_name = $display_name ?: $user->display_name;
                $custom_avatar = get_user_meta($user_id, 'custom_avatar', true);
                $user_avatar = $custom_avatar ?: get_avatar_url($user_id, array('size' => 64));
            }
        }

        // Get review likes
        $review_likes = isset($entry['likes']) && is_array($entry['likes']) ? $entry['likes'] : array();
        $is_review_liked = $current_user_id > 0 && in_array($current_user_id, $review_likes);
        
        // Get replies
        $replies = isset($entry['replies']) && is_array($entry['replies']) ? $entry['replies'] : array();
        $formatted_replies = array();
        foreach ($replies as $reply) {
            $reply_user_id = isset($reply['user_id']) ? intval($reply['user_id']) : 0;
            $reply_user = $reply_user_id ? get_userdata($reply_user_id) : null;
            $reply_display_name = $reply_user ? ($reply_user->display_name ?: $reply_user->user_login) : __('User', 'nymia');
            
            $reply_avatar = get_template_directory_uri() . '/assets/images/profile.png';
            if ($reply_user_id) {
                $reply_custom_avatar = get_user_meta($reply_user_id, 'custom_avatar', true);
                $reply_avatar = $reply_custom_avatar ?: get_avatar_url($reply_user_id, array('size' => 64));
            }
            
            // Get reply likes
            $reply_likes = isset($reply['likes']) && is_array($reply['likes']) ? $reply['likes'] : array();
            $is_reply_liked = $current_user_id > 0 && in_array($current_user_id, $reply_likes);
            
            $formatted_replies[] = array(
                'id' => isset($reply['id']) ? $reply['id'] : '',
                'user_id' => $reply_user_id,
                'display_name' => $reply_display_name,
                'avatar' => esc_url($reply_avatar),
                'comment' => isset($reply['comment']) ? $reply['comment'] : '',
                'timestamp' => isset($reply['timestamp']) ? $reply['timestamp'] : current_time('mysql'),
                'time_human' => human_time_diff(strtotime(isset($reply['timestamp']) ? $reply['timestamp'] : current_time('mysql')), current_time('timestamp')) . ' ' . __('ago', 'nymia'),
                'like_count' => count($reply_likes),
                'is_liked' => $is_reply_liked,
            );
        }

        $formatted[] = array(
            'id' => isset($entry['id']) ? $entry['id'] : uniqid('review_'),
            'user_id' => $user_id,
            'display_name' => $display_name ?: __('Listener', 'nymia'),
            'avatar' => esc_url($user_avatar),
            'rating' => isset($entry['rating']) ? intval($entry['rating']) : 0,
            'comment' => isset($entry['comment']) ? $entry['comment'] : '',
            'timestamp' => isset($entry['timestamp']) ? $entry['timestamp'] : current_time('mysql'),
            'time_human' => human_time_diff(strtotime(isset($entry['timestamp']) ? $entry['timestamp'] : current_time('mysql')), current_time('timestamp')) . ' ' . __('ago', 'nymia'),
            'like_count' => count($review_likes),
            'is_liked' => $is_review_liked,
            'replies' => $formatted_replies,
        );
    }

    return array(
        'audio_id' => intval($audio_id),
        'average' => $average,
        'count' => $count,
        'review_count' => $count,
        'reviews' => $formatted
    );
}

function nymia_sync_audio_rating_in_cache($audio_id, $average, $count = null) {
    $updated = false;
    $all_audio = get_transient('nymia_all_audio');
    if ($all_audio && is_array($all_audio)) {
        foreach ($all_audio as $index => $audio) {
            if (isset($audio['id']) && intval($audio['id']) === intval($audio_id)) {
                $all_audio[$index]['rating'] = $average;
                if ($count !== null) {
                    $all_audio[$index]['review_count'] = $count;
                }
                $updated = true;
                break;
            }
        }
        if ($updated) {
            set_transient('nymia_all_audio', $all_audio, 30 * DAY_IN_SECONDS);
        }
    }

    $owner_id = nymia_get_audio_owner_id($audio_id);
    if ($owner_id) {
        $user_audio = get_transient('nymia_user_audio_' . $owner_id);
        if ($user_audio && is_array($user_audio)) {
            foreach ($user_audio as $index => $audio) {
                if (isset($audio['id']) && intval($audio['id']) === intval($audio_id)) {
                    $user_audio[$index]['rating'] = $average;
                    if ($count !== null) {
                        $user_audio[$index]['review_count'] = $count;
                    }
                    break;
                }
            }
            set_transient('nymia_user_audio_' . $owner_id, $user_audio, 30 * DAY_IN_SECONDS);
        }
    }
}

function nymia_submit_audio_review() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('You must be logged in to leave a review.', 'nymia')), 401);
    }

    check_ajax_referer('nymia_audio_review_nonce', 'nonce');

    $audio_id = isset($_POST['audio_id']) ? intval($_POST['audio_id']) : 0;
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
    $comment = isset($_POST['comment']) ? sanitize_textarea_field(wp_unslash($_POST['comment'])) : '';

    if (!$audio_id) {
        wp_send_json_error(array('message' => __('Invalid audio track.', 'nymia')));
    }

    if ($rating < 1 || $rating > 5) {
        wp_send_json_error(array('message' => __('Rating must be between 1 and 5 stars.', 'nymia')));
    }

    $user_id = get_current_user_id();
    $reviews = nymia_get_audio_reviews($audio_id);
    $timestamp = current_time('mysql');
    $display_name = wp_get_current_user()->display_name ?: wp_get_current_user()->user_login;

    $updated = false;
    foreach ($reviews as $index => $entry) {
        if (isset($entry['user_id']) && intval($entry['user_id']) === $user_id) {
            $reviews[$index]['rating'] = $rating;
            $reviews[$index]['comment'] = $comment;
            $reviews[$index]['timestamp'] = $timestamp;
            $reviews[$index]['display_name'] = $display_name;
            $updated = true;
            break;
        }
    }

    if (!$updated) {
        $reviews[] = array(
            'user_id' => $user_id,
            'display_name' => $display_name,
            'rating' => $rating,
            'comment' => $comment,
            'timestamp' => $timestamp
        );
    }

    update_post_meta($audio_id, '_nymia_audio_reviews', $reviews);

    $sum = 0;
    foreach ($reviews as $entry) {
        $sum += isset($entry['rating']) ? intval($entry['rating']) : 0;
    }
    $count = count($reviews);
    $average = $count > 0 ? round($sum / $count, 1) : 0;

    update_post_meta($audio_id, '_nymia_audio_rating_sum', $sum);
    update_post_meta($audio_id, '_nymia_audio_rating_count', $count);

    nymia_sync_audio_rating_in_cache($audio_id, $average, $count);

    wp_send_json_success(nymia_prepare_audio_reviews_payload($audio_id));
}
add_action('wp_ajax_nymia_submit_audio_review', 'nymia_submit_audio_review');

function nymia_fetch_audio_reviews() {
    check_ajax_referer('nymia_audio_review_nonce', 'nonce');
    $audio_id = isset($_POST['audio_id']) ? intval($_POST['audio_id']) : 0;
    if (!$audio_id) {
        wp_send_json_error(array('message' => __('Invalid audio track.', 'nymia')));
    }
    wp_send_json_success(nymia_prepare_audio_reviews_payload($audio_id));
}
add_action('wp_ajax_nymia_fetch_audio_reviews', 'nymia_fetch_audio_reviews');
add_action('wp_ajax_nopriv_nymia_fetch_audio_reviews', 'nymia_fetch_audio_reviews');

// ==========================================
// AUDIO REVIEW LIKES & REPLIES
// ==========================================
function nymia_toggle_audio_review_like() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to like reviews.', 'nymia')), 401);
    }

    check_ajax_referer('nymia_audio_review_nonce', 'nonce');

    $audio_id = isset($_POST['audio_id']) ? intval($_POST['audio_id']) : 0;
    $review_id = isset($_POST['review_id']) ? sanitize_text_field(wp_unslash($_POST['review_id'])) : '';
    $is_reply = isset($_POST['is_reply']) ? (bool)$_POST['is_reply'] : false;
    $parent_review_id = isset($_POST['parent_review_id']) ? sanitize_text_field(wp_unslash($_POST['parent_review_id'])) : '';

    if (!$audio_id || !$review_id) {
        wp_send_json_error(array('message' => __('Invalid request.', 'nymia')));
    }

    $user_id = get_current_user_id();
    $reviews = nymia_get_audio_reviews($audio_id);

    foreach ($reviews as $index => $review) {
        if ($is_reply && isset($review['id']) && $review['id'] === $parent_review_id) {
            // Handle reply like
            if (isset($review['replies']) && is_array($review['replies'])) {
                foreach ($review['replies'] as $reply_index => $reply) {
                    if (isset($reply['id']) && $reply['id'] === $review_id) {
                        $reply_likes = isset($reply['likes']) && is_array($reply['likes']) ? $reply['likes'] : array();
                        $is_liked = in_array($user_id, $reply_likes);
                        
                        if ($is_liked) {
                            $reply_likes = array_values(array_filter($reply_likes, function($id) use ($user_id) {
                                return intval($id) !== $user_id;
                            }));
                        } else {
                            if (!in_array($user_id, $reply_likes)) {
                                $reply_likes[] = $user_id;
                            }
                        }
                        
                        $reviews[$index]['replies'][$reply_index]['likes'] = $reply_likes;
                        update_post_meta($audio_id, '_nymia_audio_reviews', $reviews);
                        
                        wp_send_json_success(array(
                            'like_count' => count($reply_likes),
                            'is_liked' => !$is_liked,
                        ));
                        return;
                    }
                }
            }
        } elseif (!$is_reply && isset($review['id']) && $review['id'] === $review_id) {
            // Handle review like
            $review_likes = isset($review['likes']) && is_array($review['likes']) ? $review['likes'] : array();
            $is_liked = in_array($user_id, $review_likes);
            
            if ($is_liked) {
                $review_likes = array_values(array_filter($review_likes, function($id) use ($user_id) {
                    return intval($id) !== $user_id;
                }));
            } else {
                if (!in_array($user_id, $review_likes)) {
                    $review_likes[] = $user_id;
                }
            }
            
            $reviews[$index]['likes'] = $review_likes;
            update_post_meta($audio_id, '_nymia_audio_reviews', $reviews);
            
            wp_send_json_success(array(
                'like_count' => count($review_likes),
                'is_liked' => !$is_liked,
            ));
            return;
        }
    }

    wp_send_json_error(array('message' => __('Review not found.', 'nymia')));
}
add_action('wp_ajax_nymia_toggle_audio_review_like', 'nymia_toggle_audio_review_like');

function nymia_submit_audio_review_reply() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to reply.', 'nymia')), 401);
    }

    check_ajax_referer('nymia_audio_review_nonce', 'nonce');

    $audio_id = isset($_POST['audio_id']) ? intval($_POST['audio_id']) : 0;
    $parent_review_id = isset($_POST['parent_review_id']) ? sanitize_text_field(wp_unslash($_POST['parent_review_id'])) : '';
    $comment = isset($_POST['comment']) ? sanitize_textarea_field(wp_unslash($_POST['comment'])) : '';

    if (!$audio_id || !$parent_review_id) {
        wp_send_json_error(array('message' => __('Invalid request.', 'nymia')));
    }

    if (trim($comment) === '') {
        wp_send_json_error(array('message' => __('Please enter a reply.', 'nymia')));
    }

    $user_id = get_current_user_id();
    $reviews = nymia_get_audio_reviews($audio_id);
    $timestamp = current_time('mysql');
    $display_name = wp_get_current_user()->display_name ?: wp_get_current_user()->user_login;

    foreach ($reviews as $index => $review) {
        if (isset($review['id']) && $review['id'] === $parent_review_id) {
            if (!isset($reviews[$index]['replies'])) {
                $reviews[$index]['replies'] = array();
            }
            
            $new_reply = array(
                'id' => uniqid('reply_'),
                'user_id' => $user_id,
                'comment' => mb_substr($comment, 0, 2000),
                'timestamp' => $timestamp,
                'display_name' => $display_name,
                'likes' => array(),
            );
            
            $reviews[$index]['replies'][] = $new_reply;
            update_post_meta($audio_id, '_nymia_audio_reviews', $reviews);
            
            // Send notification to review author
            $review_author_id = isset($review['user_id']) ? intval($review['user_id']) : 0;
            if ($review_author_id !== $user_id && function_exists('nymia_create_notification')) {
                $actor = get_userdata($user_id);
                $actor_name = $actor ? ($actor->display_name ?: $actor->user_login) : __('Someone', 'nymia');
                $single_audio_page = get_page_by_path('single-audio');
                $audio_link = $single_audio_page ? get_permalink($single_audio_page) : home_url('/single-audio/');
                $audio_link = add_query_arg('audio_id', $audio_id, $audio_link);
                nymia_create_notification(
                    $review_author_id,
                    'review_reply',
                    sprintf(__('%s replied to your review', 'nymia'), $actor_name),
                    $audio_link,
                    $user_id
                );
            }
            
            // Format reply for response
            $avatar = get_template_directory_uri() . '/assets/images/profile.png';
            $custom_avatar = get_user_meta($user_id, 'custom_avatar', true);
            $avatar = $custom_avatar ?: get_avatar_url($user_id, array('size' => 64));
            
            wp_send_json_success(array(
                'reply' => array(
                    'id' => $new_reply['id'],
                    'user_id' => $user_id,
                    'display_name' => $display_name,
                    'avatar' => esc_url($avatar),
                    'comment' => $new_reply['comment'],
                    'timestamp' => $timestamp,
                    'time_human' => human_time_diff(strtotime($timestamp), current_time('timestamp')) . ' ' . __('ago', 'nymia'),
                    'like_count' => 0,
                    'is_liked' => false,
                ),
            ));
            return;
        }
    }

    wp_send_json_error(array('message' => __('Review not found.', 'nymia')));
}
add_action('wp_ajax_nymia_submit_audio_review_reply', 'nymia_submit_audio_review_reply');

// ==========================================
// EBOOK REVIEWS (RATINGS + COMMENTS)
// ==========================================
function nymia_get_ebook_reviews($ebook_id) {
    $reviews = get_post_meta($ebook_id, '_nymia_ebook_reviews', true);
    return is_array($reviews) ? $reviews : array();
}

function nymia_get_ebook_owner_id($ebook_id) {
    $owner = get_post_meta($ebook_id, '_nymia_ebook_owner', true);
    if ($owner) {
        return intval($owner);
    }
    $all_ebooks = get_transient('nymia_all_ebooks');
    if ($all_ebooks && is_array($all_ebooks)) {
        foreach ($all_ebooks as $ebook) {
            if (isset($ebook['id']) && (string)$ebook['id'] === (string)$ebook_id) {
                $owner_id = isset($ebook['user_id']) ? intval($ebook['user_id']) : 0;
                if ($owner_id) {
                    update_post_meta($ebook_id, '_nymia_ebook_owner', $owner_id);
                }
                return $owner_id;
            }
        }
    }
    return 0;
}

function nymia_prepare_ebook_reviews_payload($ebook_id) {
    $reviews = nymia_get_ebook_reviews($ebook_id);
    $count = count($reviews);
    $average = 0;
    if ($count > 0) {
        $sum = 0;
        foreach ($reviews as $entry) {
            $sum += isset($entry['rating']) ? intval($entry['rating']) : 0;
        }
        $average = $sum > 0 ? round($sum / $count, 1) : 0;
    }

    $current_user_id = get_current_user_id();
    $formatted = array();
    foreach ($reviews as $entry) {
        $user_id = isset($entry['user_id']) ? intval($entry['user_id']) : 0;
        $display_name = isset($entry['display_name']) ? $entry['display_name'] : '';
        $user_avatar = get_template_directory_uri() . '/assets/images/profile.png';
        if ($user_id) {
            $user = get_userdata($user_id);
            if ($user) {
                $display_name = $display_name ?: $user->display_name;
                $custom_avatar = get_user_meta($user_id, 'custom_avatar', true);
                $user_avatar = $custom_avatar ?: get_avatar_url($user_id, array('size' => 64));
            }
        }

        $timestamp = isset($entry['timestamp']) ? $entry['timestamp'] : current_time('mysql');

        // Get review likes
        $review_likes = isset($entry['likes']) && is_array($entry['likes']) ? $entry['likes'] : array();
        $is_review_liked = $current_user_id > 0 && in_array($current_user_id, $review_likes);
        
        // Get replies
        $replies = isset($entry['replies']) && is_array($entry['replies']) ? $entry['replies'] : array();
        $formatted_replies = array();
        foreach ($replies as $reply) {
            $reply_user_id = isset($reply['user_id']) ? intval($reply['user_id']) : 0;
            $reply_user = $reply_user_id ? get_userdata($reply_user_id) : null;
            $reply_display_name = $reply_user ? ($reply_user->display_name ?: $reply_user->user_login) : __('User', 'nymia');
            
            $reply_avatar = get_template_directory_uri() . '/assets/images/profile.png';
            if ($reply_user_id) {
                $reply_custom_avatar = get_user_meta($reply_user_id, 'custom_avatar', true);
                $reply_avatar = $reply_custom_avatar ?: get_avatar_url($reply_user_id, array('size' => 64));
            }
            
            // Get reply likes
            $reply_likes = isset($reply['likes']) && is_array($reply['likes']) ? $reply['likes'] : array();
            $is_reply_liked = $current_user_id > 0 && in_array($current_user_id, $reply_likes);
            
            $formatted_replies[] = array(
                'id' => isset($reply['id']) ? $reply['id'] : '',
                'user_id' => $reply_user_id,
                'display_name' => $reply_display_name,
                'avatar' => esc_url($reply_avatar),
                'comment' => isset($reply['comment']) ? $reply['comment'] : '',
                'timestamp' => isset($reply['timestamp']) ? $reply['timestamp'] : current_time('mysql'),
                'time_human' => human_time_diff(strtotime(isset($reply['timestamp']) ? $reply['timestamp'] : current_time('mysql')), current_time('timestamp')) . ' ' . __('ago', 'nymia'),
                'like_count' => count($reply_likes),
                'is_liked' => $is_reply_liked,
            );
        }

        $formatted[] = array(
            'id' => isset($entry['id']) ? $entry['id'] : uniqid('review_'),
            'user_id' => $user_id,
            'display_name' => $display_name ?: __('Reader', 'nymia'),
            'avatar' => esc_url($user_avatar),
            'rating' => isset($entry['rating']) ? intval($entry['rating']) : 0,
            'comment' => isset($entry['comment']) ? $entry['comment'] : '',
            'timestamp' => $timestamp,
            'time_human' => human_time_diff(strtotime($timestamp), current_time('timestamp')) . ' ' . __('ago', 'nymia'),
            'like_count' => count($review_likes),
            'is_liked' => $is_review_liked,
            'replies' => $formatted_replies,
        );
    }

    return array(
        'ebook_id' => intval($ebook_id),
        'average' => $average,
        'count' => $count,
        'reviews' => $formatted
    );
}

function nymia_sync_ebook_rating_in_cache($ebook_id, $average, $count = null) {
    $all_ebooks = get_transient('nymia_all_ebooks');
    if ($all_ebooks && is_array($all_ebooks)) {
        foreach ($all_ebooks as $index => $ebook) {
            if (isset($ebook['id']) && (string)$ebook['id'] === (string)$ebook_id) {
                $all_ebooks[$index]['rating'] = $average;
                if ($count !== null) {
                    $all_ebooks[$index]['review_count'] = $count;
                }
                break;
            }
        }
        set_transient('nymia_all_ebooks', $all_ebooks, 30 * DAY_IN_SECONDS);
    }

    $owner_id = nymia_get_ebook_owner_id($ebook_id);
    if ($owner_id) {
        $user_key = 'nymia_user_ebook_' . $owner_id;
        $user_ebooks = get_transient($user_key);
        if ($user_ebooks && is_array($user_ebooks)) {
            foreach ($user_ebooks as $index => $ebook) {
                if (isset($ebook['id']) && (string)$ebook['id'] === (string)$ebook_id) {
                    $user_ebooks[$index]['rating'] = $average;
                    if ($count !== null) {
                        $user_ebooks[$index]['review_count'] = $count;
                    }
                    break;
                }
            }
            set_transient($user_key, $user_ebooks, 30 * DAY_IN_SECONDS);
        }
    }
}

function nymia_submit_ebook_review() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('You must be logged in to leave a review.', 'nymia')), 401);
    }

    check_ajax_referer('nymia_ebook_review_nonce', 'nonce');

    $ebook_id = isset($_POST['ebook_id']) ? intval($_POST['ebook_id']) : 0;
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
    $comment = isset($_POST['comment']) ? sanitize_textarea_field(wp_unslash($_POST['comment'])) : '';

    if (!$ebook_id) {
        wp_send_json_error(array('message' => __('Invalid ebook.', 'nymia')));
    }

    if ($rating < 1 || $rating > 5) {
        wp_send_json_error(array('message' => __('Rating must be between 1 and 5 stars.', 'nymia')));
    }

    $user_id = get_current_user_id();
    $reviews = nymia_get_ebook_reviews($ebook_id);
    $timestamp = current_time('mysql');
    $current_user = wp_get_current_user();
    $display_name = $current_user->display_name ?: $current_user->user_login;

    $updated = false;
    foreach ($reviews as $index => $entry) {
        if (isset($entry['user_id']) && intval($entry['user_id']) === $user_id) {
            $reviews[$index]['rating'] = $rating;
            $reviews[$index]['comment'] = $comment;
            $reviews[$index]['timestamp'] = $timestamp;
            $reviews[$index]['display_name'] = $display_name;
            $updated = true;
            break;
        }
    }

    if (!$updated) {
        $reviews[] = array(
            'id' => uniqid('review_'),
            'user_id' => $user_id,
            'display_name' => $display_name,
            'rating' => $rating,
            'comment' => $comment,
            'timestamp' => $timestamp,
            'likes' => array(),
            'replies' => array()
        );
    } else {
        // Ensure existing review has ID and arrays
        foreach ($reviews as $index => $entry) {
            if (isset($entry['user_id']) && intval($entry['user_id']) === $user_id) {
                if (!isset($reviews[$index]['id'])) {
                    $reviews[$index]['id'] = uniqid('review_');
                }
                if (!isset($reviews[$index]['likes'])) {
                    $reviews[$index]['likes'] = array();
                }
                if (!isset($reviews[$index]['replies'])) {
                    $reviews[$index]['replies'] = array();
                }
                break;
            }
        }
    }

    update_post_meta($ebook_id, '_nymia_ebook_reviews', $reviews);

    $sum = 0;
    foreach ($reviews as $entry) {
        $sum += isset($entry['rating']) ? intval($entry['rating']) : 0;
    }
    $count = count($reviews);
    $average = $count > 0 ? round($sum / $count, 1) : 0;

    update_post_meta($ebook_id, '_nymia_ebook_rating_sum', $sum);
    update_post_meta($ebook_id, '_nymia_ebook_rating_count', $count);

    nymia_sync_ebook_rating_in_cache($ebook_id, $average, $count);

    wp_send_json_success(nymia_prepare_ebook_reviews_payload($ebook_id));
}
add_action('wp_ajax_nymia_submit_ebook_review', 'nymia_submit_ebook_review');

function nymia_fetch_ebook_reviews() {
    check_ajax_referer('nymia_ebook_review_nonce', 'nonce');
    $ebook_id = isset($_POST['ebook_id']) ? intval($_POST['ebook_id']) : 0;
    if (!$ebook_id) {
        wp_send_json_error(array('message' => __('Invalid ebook.', 'nymia')));
    }
    wp_send_json_success(nymia_prepare_ebook_reviews_payload($ebook_id));
}
add_action('wp_ajax_nymia_fetch_ebook_reviews', 'nymia_fetch_ebook_reviews');
add_action('wp_ajax_nopriv_nymia_fetch_ebook_reviews', 'nymia_fetch_ebook_reviews');

// ==========================================
// EBOOK REVIEW LIKES & REPLIES
// ==========================================
function nymia_toggle_ebook_review_like() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to like reviews.', 'nymia')), 401);
    }

    check_ajax_referer('nymia_ebook_review_nonce', 'nonce');

    $ebook_id = isset($_POST['ebook_id']) ? intval($_POST['ebook_id']) : 0;
    $review_id = isset($_POST['review_id']) ? sanitize_text_field(wp_unslash($_POST['review_id'])) : '';
    $is_reply = isset($_POST['is_reply']) ? (bool)$_POST['is_reply'] : false;
    $parent_review_id = isset($_POST['parent_review_id']) ? sanitize_text_field(wp_unslash($_POST['parent_review_id'])) : '';

    if (!$ebook_id || !$review_id) {
        wp_send_json_error(array('message' => __('Invalid request.', 'nymia')));
    }

    $user_id = get_current_user_id();
    $reviews = nymia_get_ebook_reviews($ebook_id);

    foreach ($reviews as $index => $review) {
        if ($is_reply && isset($review['id']) && $review['id'] === $parent_review_id) {
            // Handle reply like
            if (isset($review['replies']) && is_array($review['replies'])) {
                foreach ($review['replies'] as $reply_index => $reply) {
                    if (isset($reply['id']) && $reply['id'] === $review_id) {
                        $reply_likes = isset($reply['likes']) && is_array($reply['likes']) ? $reply['likes'] : array();
                        $is_liked = in_array($user_id, $reply_likes);
                        
                        if ($is_liked) {
                            $reply_likes = array_values(array_filter($reply_likes, function($id) use ($user_id) {
                                return intval($id) !== $user_id;
                            }));
                        } else {
                            if (!in_array($user_id, $reply_likes)) {
                                $reply_likes[] = $user_id;
                            }
                        }
                        
                        $reviews[$index]['replies'][$reply_index]['likes'] = $reply_likes;
                        update_post_meta($ebook_id, '_nymia_ebook_reviews', $reviews);
                        
                        wp_send_json_success(array(
                            'like_count' => count($reply_likes),
                            'is_liked' => !$is_liked,
                        ));
                        return;
                    }
                }
            }
        } elseif (!$is_reply && isset($review['id']) && $review['id'] === $review_id) {
            // Handle review like
            $review_likes = isset($review['likes']) && is_array($review['likes']) ? $review['likes'] : array();
            $is_liked = in_array($user_id, $review_likes);
            
            if ($is_liked) {
                $review_likes = array_values(array_filter($review_likes, function($id) use ($user_id) {
                    return intval($id) !== $user_id;
                }));
            } else {
                if (!in_array($user_id, $review_likes)) {
                    $review_likes[] = $user_id;
                }
            }
            
            $reviews[$index]['likes'] = $review_likes;
            update_post_meta($ebook_id, '_nymia_ebook_reviews', $reviews);
            
            wp_send_json_success(array(
                'like_count' => count($review_likes),
                'is_liked' => !$is_liked,
            ));
            return;
        }
    }

    wp_send_json_error(array('message' => __('Review not found.', 'nymia')));
}
add_action('wp_ajax_nymia_toggle_ebook_review_like', 'nymia_toggle_ebook_review_like');

function nymia_submit_ebook_review_reply() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to reply.', 'nymia')), 401);
    }

    check_ajax_referer('nymia_ebook_review_nonce', 'nonce');

    $ebook_id = isset($_POST['ebook_id']) ? intval($_POST['ebook_id']) : 0;
    $parent_review_id = isset($_POST['parent_review_id']) ? sanitize_text_field(wp_unslash($_POST['parent_review_id'])) : '';
    $comment = isset($_POST['comment']) ? sanitize_textarea_field(wp_unslash($_POST['comment'])) : '';

    if (!$ebook_id || !$parent_review_id) {
        wp_send_json_error(array('message' => __('Invalid request.', 'nymia')));
    }

    if (trim($comment) === '') {
        wp_send_json_error(array('message' => __('Please enter a reply.', 'nymia')));
    }

    $user_id = get_current_user_id();
    $reviews = nymia_get_ebook_reviews($ebook_id);
    $timestamp = current_time('mysql');
    $current_user = wp_get_current_user();
    $display_name = $current_user->display_name ?: $current_user->user_login;

    foreach ($reviews as $index => $review) {
        if (isset($review['id']) && $review['id'] === $parent_review_id) {
            if (!isset($reviews[$index]['replies'])) {
                $reviews[$index]['replies'] = array();
            }
            
            $new_reply = array(
                'id' => uniqid('reply_'),
                'user_id' => $user_id,
                'comment' => mb_substr($comment, 0, 2000),
                'timestamp' => $timestamp,
                'display_name' => $display_name,
                'likes' => array(),
            );
            
            $reviews[$index]['replies'][] = $new_reply;
            update_post_meta($ebook_id, '_nymia_ebook_reviews', $reviews);
            
            // Send notification to review author
            $review_author_id = isset($review['user_id']) ? intval($review['user_id']) : 0;
            if ($review_author_id !== $user_id && function_exists('nymia_create_notification')) {
                $actor = get_userdata($user_id);
                $actor_name = $actor ? ($actor->display_name ?: $actor->user_login) : __('Someone', 'nymia');
                $single_ebook_page = get_page_by_path('single-ebook');
                $ebook_link = $single_ebook_page ? get_permalink($single_ebook_page) : home_url('/single-ebook/');
                $ebook_link = add_query_arg('ebook_id', $ebook_id, $ebook_link);
                nymia_create_notification(
                    $review_author_id,
                    'review_reply',
                    sprintf(__('%s replied to your review', 'nymia'), $actor_name),
                    $ebook_link,
                    $user_id
                );
            }
            
            // Format reply for response
            $avatar = get_template_directory_uri() . '/assets/images/profile.png';
            $custom_avatar = get_user_meta($user_id, 'custom_avatar', true);
            $avatar = $custom_avatar ?: get_avatar_url($user_id, array('size' => 64));
            
            wp_send_json_success(array(
                'reply' => array(
                    'id' => $new_reply['id'],
                    'user_id' => $user_id,
                    'display_name' => $display_name,
                    'avatar' => esc_url($avatar),
                    'comment' => $new_reply['comment'],
                    'timestamp' => $timestamp,
                    'time_human' => human_time_diff(strtotime($timestamp), current_time('timestamp')) . ' ' . __('ago', 'nymia'),
                    'like_count' => 0,
                    'is_liked' => false,
                ),
            ));
            return;
        }
    }

    wp_send_json_error(array('message' => __('Review not found.', 'nymia')));
}
add_action('wp_ajax_nymia_submit_ebook_review_reply', 'nymia_submit_ebook_review_reply');

/**
 * GET ALL CREATORS WITH AUDIO
 * ---------------------------
 * Retrieves all creators who have uploaded audio files, grouped by creator
 * @return array Creators with their audio files
 */
function nymia_get_all_creators_with_audio() {
    $creators_data = array();
    
    // Get all registered users
    $users = get_users();
    
    foreach ($users as $user) {
        $user_id = $user->ID;
        $audio_posts = get_transient('nymia_user_audio_' . $user_id);
        
        // Only include creators who have uploaded audio
        if ($audio_posts && is_array($audio_posts) && !empty($audio_posts)) {
            // Get user avatar
            $avatar_url = get_avatar_url($user_id, array('size' => 150));
            $custom_avatar = get_user_meta($user_id, 'custom_avatar', true);
            if ($custom_avatar) {
                $avatar_url = $custom_avatar;
            }
            
            // Determine primary cover image (first real cover, fallback to avatar or placeholder)
            $primary_cover_image = '';
            $placeholder_cover = get_template_directory_uri() . '/assets/images/audio-placeholder.jpg';
            if (!empty($audio_posts[0]['cover_image'])) {
                $primary_cover_image = nymia_normalize_media_url($audio_posts[0]['cover_image']);
            }
            if (empty($primary_cover_image)) {
                $first_meta_cover = !empty($audio_posts[0]['id']) ? get_post_meta($audio_posts[0]['id'], '_nymia_audio_cover_image', true) : '';
                $primary_cover_image = nymia_normalize_media_url($first_meta_cover);
            }
            if (empty($primary_cover_image)) {
                $primary_cover_image = nymia_normalize_media_url(get_user_meta($user_id, 'cover_image', true));
            }
            if (empty($primary_cover_image)) {
                $primary_cover_image = $avatar_url ?: $placeholder_cover;
            }
            
            // Calculate total views and average rating
            $total_views = 0;
            $total_rating = 0;
            $rating_count = 0;
            foreach ($audio_posts as $audio) {
                $total_views += isset($audio['views']) ? intval($audio['views']) : 0;
                if (isset($audio['rating']) && $audio['rating'] > 0) {
                    $total_rating += floatval($audio['rating']);
                    $rating_count++;
                }
            }
            
            $avg_rating = $rating_count > 0 ? round($total_rating / $rating_count, 1) : 0;
            
            // Format views
            $views_formatted = $total_views >= 1000 ? round($total_views / 1000, 1) . 'k' : (string)$total_views;
            
            // Get category from first audio post or use default
            $category = !empty($audio_posts[0]['category']) ? $audio_posts[0]['category'] : 'General';
            
            // Format audio files for display
            $formatted_audio_files = array();
            foreach ($audio_posts as $audio) {
                $cover_image = isset($audio['cover_image']) ? $audio['cover_image'] : '';
                $cover_image = nymia_normalize_media_url($cover_image);
                if (empty($cover_image) && !empty($audio['id'])) {
                    $meta_cover = get_post_meta($audio['id'], '_nymia_audio_cover_image', true);
                    $cover_image = nymia_normalize_media_url($meta_cover);
                }
                if (empty($cover_image)) {
                    $cover_image = $placeholder_cover;
                }
                if (empty($primary_cover_image) || $primary_cover_image === $avatar_url || $primary_cover_image === $placeholder_cover) {
                    $primary_cover_image = $cover_image;
                }
                $review_count = isset($audio['review_count']) ? intval($audio['review_count']) : 0;
                if (!$review_count && !empty($audio['id'])) {
                    $review_count = intval(get_post_meta($audio['id'], '_nymia_audio_rating_count', true));
                }
                $formatted_audio_files[] = array(
                    'title' => $audio['title'],
                    'duration' => isset($audio['duration']) ? $audio['duration'] : '0:00',
                    'rating' => isset($audio['rating']) ? floatval($audio['rating']) : 0,
                    'url' => isset($audio['url']) ? $audio['url'] : '',
                    'cover_image' => $cover_image,
                    'paid_access' => isset($audio['paid_access']) ? $audio['paid_access'] : 'no',
                    'price' => isset($audio['price']) ? floatval($audio['price']) : 0,
                    'review_count' => $review_count,
                    'user_id' => $user_id
                );
            }
            
            $creators_data[] = array(
                'user_id' => $user_id,
                'name' => $user->display_name ? $user->display_name : $user->user_login,
                'avatar' => $avatar_url,
                'image' => $primary_cover_image ?: $placeholder_cover,
                'views' => $views_formatted,
                'rating' => $avg_rating,
                'category' => $category,
                'subcategory' => '', // Can be added later if needed
                'audio_files' => $formatted_audio_files
            );
        }
    }
    
    // Sort by total views or rating (most popular first)
    usort($creators_data, function($a, $b) {
        // Sort by rating first, then by views
        if ($b['rating'] != $a['rating']) {
            return $b['rating'] <=> $a['rating'];
        }
        return strcmp($b['views'], $a['views']);
    });
    
    return $creators_data;
} // END: nymia_get_all_creators_with_audio()

/**
 * LOCALIZE SCRIPT FOR AJAX
 * ------------------------
 * Makes AJAX URL and nonce available to JavaScript
 * Hooks into: wp_enqueue_scripts
 */
function nymia_localize_scripts() {
    // DEPRECATED: Localization is handled in nymia_scripts() with followNonce
    // This duplicate localization is being overridden
    wp_localize_script('nymia-script', 'nymiaAjax', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('nymia_audio_upload'),
        'followNonce' => wp_create_nonce('nymia_follow_action')
    ));
} // END: nymia_localize_scripts()
add_action('wp_enqueue_scripts', 'nymia_localize_scripts');

/**
 * ALLOW AUDIO FILE UPLOADS
 * -------------------------
 * Adds audio MIME types to WordPress allowed upload types
 * Hooks into: upload_mimes filter
 */
function nymia_allow_audio_uploads($mimes) {
    $mimes['wav'] = 'audio/wav';
    $mimes['mp3'] = 'audio/mpeg';
    $mimes['ogg'] = 'audio/ogg';
    $mimes['m4a'] = 'audio/m4a';
    $mimes['flac'] = 'audio/flac';
    $mimes['mp4'] = 'audio/mp4';
    $mimes['webm'] = 'audio/webm';
    
    // Add ebook MIME types
    $mimes['pdf'] = 'application/pdf';
    $mimes['epub'] = 'application/epub+zip';
    $mimes['mobi'] = 'application/x-mobipocket-ebook';
    $mimes['txt'] = 'text/plain';
    
    return $mimes;
} // END: nymia_allow_audio_uploads()
add_filter('upload_mimes', 'nymia_allow_audio_uploads');

/**
 * ADD AUDIO MIME TYPES
 * --------------------
 * Registers audio MIME types with WordPress
 * Hooks into: get_allowed_mime_types filter
 */
function nymia_add_audio_mime_types($types) {
    $types[] = 'audio/wav';
    $types[] = 'audio/x-wav';
    $types[] = 'audio/wave';
    $types[] = 'audio/mpeg';
    $types[] = 'audio/mp3';
    $types[] = 'audio/ogg';
    $types[] = 'audio/m4a';
    $types[] = 'audio/flac';
    
    // Add ebook MIME types
    $types[] = 'application/pdf';
    $types[] = 'application/epub+zip';
    $types[] = 'application/x-mobipocket-ebook';
    $types[] = 'text/plain';
    
    return $types;
} // END: nymia_add_audio_mime_types()
add_filter('get_allowed_mime_types', 'nymia_add_audio_mime_types');

// ==========================================
// EBOOK SYSTEM
// ==========================================
/**
 * INCLUDE EBOOK FUNCTIONS
 * -----------------------
 * Loads ebook functionality for all pages
 */
require_once get_template_directory() . '/create-ebook/includes/ebook-functions.php';
// Archive module additions (unlock/purchase helpers)
require_once get_template_directory() . '/ebook-archive/includes/ebook-archive-functions.php';

// ==========================================
// AUTHENTICATION HANDLERS
// ==========================================
/**
 * DYNAMIC GET LOGIN URL HELPER
 * Resolves the active login page URL across all environments (supports /login/ and /page-login/)
 */
function nymia_get_login_url($redirect = '') {
    static $cached_login_url = null;
    if ($cached_login_url === null) {
        $login_page = get_page_by_path('login');
        $page_login = get_page_by_path('page-login');
        if ($login_page) {
            $cached_login_url = home_url('/login/');
        } elseif ($page_login) {
            $cached_login_url = home_url('/page-login/');
        } else {
            $cached_login_url = home_url('/login/');
        }
    }
    $url = $cached_login_url;
    if (!empty($redirect)) {
        $url = add_query_arg('redirect_to', urlencode($redirect), $url);
    }
    return $url;
}

/**
 * CUSTOM LOGIN HANDLER
 * --------------------
 * Processes login form submissions and authenticates users with username or email.
 * Properly unslashes passwords, checks email verification, and handles secure cookies.
 * Hooks into: init
 */
function nymia_custom_login_handler() {
    // Only handle POST requests where log and pwd are provided
    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['log']) && isset($_POST['pwd'])) {
        // Verify nonce if submitted from Nymia form
        if (isset($_POST['nymia_login_nonce']) && !wp_verify_nonce($_POST['nymia_login_nonce'], 'nymia_login_action')) {
            wp_safe_redirect(add_query_arg(array('login' => 'failed', 'reason' => urlencode(__('Security check failed. Please refresh and try again.', 'nymia'))), nymia_get_login_url()));
            exit;
        }

        $raw_login = trim(wp_unslash($_POST['log']));
        $raw_password = wp_unslash($_POST['pwd']);
        $remember = !empty($_POST['rememberme']);

        if (empty($raw_login) || empty($raw_password)) {
            wp_safe_redirect(add_query_arg(array('login' => 'failed', 'reason' => urlencode(__('Please provide both username/email and password.', 'nymia'))), nymia_get_login_url()));
            exit;
        }

        // Determine user login name (support email address as well as username)
        $user_login = '';
        if (strpos($raw_login, '@') !== false || is_email($raw_login)) {
            $user_by_email = get_user_by('email', $raw_login);
            if (!$user_by_email) {
                $user_by_email = get_user_by('email', strtolower($raw_login));
            }
            if ($user_by_email) {
                $user_login = $user_by_email->user_login;
            } else {
                $user_login = $raw_login;
            }
        } else {
            $user_by_login = get_user_by('login', $raw_login);
            if ($user_by_login) {
                $user_login = $user_by_login->user_login;
            } else {
                $user_login = sanitize_user($raw_login, false);
            }
        }

        $creds = array(
            'user_login'    => $user_login,
            'user_password' => $raw_password,
            'remember'      => $remember
        );

        $secure_cookie = is_ssl();
        $user = wp_signon($creds, $secure_cookie);

        if (!is_wp_error($user)) {
            // Check if email verification is required for this user
            $require_verification = get_option('nymia_enable_email_verification', '1');
            $is_verified = get_user_meta($user->ID, 'email_verified', true);

            // If verification is enabled, user meta says 0, and user cannot manage_options
            if ($require_verification === '1' && $is_verified === '0' && !user_can($user, 'manage_options')) {
                // Generate a new code so they can verify right now
                $new_code = nymia_generate_verification_code();
                $vkey = wp_generate_password(32, false);
                $expiry_mins = (int) get_option('nymia_verification_code_expiry', 15);

                $vdata = array(
                    'username' => $user->user_login,
                    'email'    => $user->user_email,
                    'user_id'  => $user->ID,
                    'verification_code' => $new_code,
                    'time'     => time()
                );
                set_transient('nymia_vkey_' . $vkey, $vdata, max(60, $expiry_mins) * MINUTE_IN_SECONDS);
                update_user_meta($user->ID, 'verification_code', $new_code);
                update_user_meta($user->ID, 'verification_key', $vkey);
                update_user_meta($user->ID, 'verification_expiry', time() + ($expiry_mins * MINUTE_IN_SECONDS));

                // Send email
                nymia_send_verification_email($user->user_email, $new_code);

                // Log out from immediate session
                wp_logout();

                wp_safe_redirect(add_query_arg(array('key' => $vkey, 'unverified' => '1'), home_url('/verify-email/')));
                exit;
            }

            wp_set_current_user($user->ID);
            wp_set_auth_cookie($user->ID, $remember, $secure_cookie);

            // Determine redirect URL
            $redirect_to = home_url('/');
            if (!empty($_POST['redirect_to'])) {
                $redirect_to = wp_validate_redirect($_POST['redirect_to'], home_url('/'));
            } elseif (!empty($_GET['redirect_to'])) {
                $redirect_to = wp_validate_redirect($_GET['redirect_to'], home_url('/'));
            }

            wp_safe_redirect($redirect_to);
            exit;
        } else {
            // Extract clean error message
            $error_code = $user->get_error_code();
            $error_msg = wp_strip_all_tags($user->get_error_message());
            if (empty($error_msg) || $error_code === 'invalid_username' || $error_code === 'incorrect_password') {
                $error_msg = __('Invalid username or password. Please check your credentials.', 'nymia');
            }

            wp_safe_redirect(add_query_arg(array(
                'login'  => 'failed',
                'reason' => urlencode($error_msg),
                'user'   => urlencode($raw_login)
            ), nymia_get_login_url()));
            exit;
        }
    }
}
add_action('init', 'nymia_custom_login_handler');

/**
 * Redirect wp-login.php and non-admin wp-admin visits to Nymia branded pages
 */
function nymia_redirect_login_page() {
    global $pagenow;
    
    // Redirect wp-login.php to active login URL
    if (isset($pagenow) && $pagenow === 'wp-login.php' && isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = isset($_GET['action']) ? sanitize_key($_GET['action']) : '';
        // Allow logout, lostpassword, resetpass, postpass to function
        if (empty($action) || $action === 'login') {
            $login_page = nymia_get_login_url();
            if (!empty($_GET['redirect_to'])) {
                $login_page = add_query_arg('redirect_to', urlencode($_GET['redirect_to']), $login_page);
            }
            if (isset($_GET['loggedout']) && $_GET['loggedout'] === 'true') {
                $login_page = add_query_arg('loggedout', 'true', $login_page);
            }
            wp_safe_redirect($login_page);
            exit;
        }
    }
}
add_action('init', 'nymia_redirect_login_page');

/**
 * Filter WordPress login_url to point to Nymia-branded login page
 */
function nymia_custom_login_url($login_url, $redirect = '', $force_reauth = false) {
    $nymia_login = home_url('/login/');
    if (!empty($redirect)) {
        $nymia_login = add_query_arg('redirect_to', urlencode($redirect), $nymia_login);
    }
    return $nymia_login;
}
add_filter('login_url', 'nymia_custom_login_url', 10, 3);

/**
 * Prevent non-admin/subscriber users from accessing /wp-admin/ dashboard
 */
function nymia_restrict_admin_dashboard_access() {
    if (is_admin() && !defined('DOING_AJAX') && (!defined('DOING_CRON') || !DOING_CRON)) {
        if (!current_user_can('edit_posts') && !current_user_can('manage_options')) {
            wp_safe_redirect(home_url('/'));
            exit;
        }
    }
}
add_action('admin_init', 'nymia_restrict_admin_dashboard_access');

/**
 * Configure PHPMailer to send through custom SMTP when enabled.
 */
function nymia_configure_smtp_mailer($phpmailer) {
    if (get_option('nymia_smtp_enabled', '0') === '1') {
        $host = get_option('nymia_smtp_host', '');
        if (!empty($host)) {
            $phpmailer->isSMTP();
            $phpmailer->Host = $host;
            $phpmailer->SMTPAuth = get_option('nymia_smtp_auth', '1') === '1';
            $phpmailer->Port = (int) get_option('nymia_smtp_port', 587);
            $phpmailer->Username = get_option('nymia_smtp_username', '');
            $phpmailer->Password = get_option('nymia_smtp_password', '');
            
            $encryption = get_option('nymia_smtp_encryption', 'tls');
            if ($encryption === 'tls' || $encryption === 'ssl') {
                $phpmailer->SMTPSecure = $encryption;
            } else {
                $phpmailer->SMTPSecure = '';
                $phpmailer->SMTPAutoTLS = false;
            }

            $from_email = get_option('nymia_smtp_from_email', '');
            $from_name = get_option('nymia_smtp_from_name', get_bloginfo('name'));
            if (!empty($from_email) && is_email($from_email)) {
                $phpmailer->setFrom($from_email, $from_name);
            }
        }
    }
}
add_action('phpmailer_init', 'nymia_configure_smtp_mailer');

/**
 * Filter outgoing mail From header
 */
function nymia_smtp_mail_from($original_email) {
    if (get_option('nymia_smtp_enabled', '0') === '1') {
        $from_email = get_option('nymia_smtp_from_email', '');
        if (!empty($from_email) && is_email($from_email)) {
            return $from_email;
        }
    }
    return $original_email;
}
add_filter('wp_mail_from', 'nymia_smtp_mail_from');

/**
 * Filter outgoing mail From name
 */
function nymia_smtp_mail_from_name($original_name) {
    if (get_option('nymia_smtp_enabled', '0') === '1') {
        $from_name = get_option('nymia_smtp_from_name', '');
        if (!empty($from_name)) {
            return $from_name;
        }
    }
    return $original_name;
}
add_filter('wp_mail_from_name', 'nymia_smtp_mail_from_name');

/**
 * AJAX handler for sending a test email from the admin page
 */
function nymia_send_test_email_handler() {
    check_ajax_referer('nymia_send_test_email_nonce', 'nonce');
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Unauthorized access.', 'nymia')));
    }

    $recipient = isset($_POST['recipient']) ? sanitize_email($_POST['recipient']) : '';
    if (empty($recipient) || !is_email($recipient)) {
        wp_send_json_error(array('message' => __('Invalid recipient email address.', 'nymia')));
    }

    $subject = sprintf(__('[Aanur] Test Email Delivery (%s)', 'nymia'), date('Y-m-d H:i:s'));
    $body = "Congratulations!\n\nThis is a test email sent from your Aanur platform.\n";
    $body .= "Your SMTP settings are working properly, and your site can successfully deliver emails!\n\n";
    $body .= "Timestamp: " . current_time('mysql') . "\n";
    $body .= "Server: " . esc_html(get_option('nymia_smtp_host', 'PHP mail()')) . "\n";
    $body .= "Port: " . esc_html(get_option('nymia_smtp_port', '587')) . "\n\n";
    $body .= "Best regards,\nThe Aanur Team";

    // Track any PHPMailer error output
    $error_info = '';
    add_action('wp_mail_failed', function($wp_error) use (&$error_info) {
        if (is_wp_error($wp_error)) {
            $error_info = $wp_error->get_error_message();
        }
    });

    $result = wp_mail($recipient, $subject, $body);

    if ($result) {
        wp_send_json_success(array(
            'message' => sprintf(__('Test email was delivered successfully to %s! Check your inbox.', 'nymia'), $recipient)
        ));
    } else {
        $debug_msg = $error_info ? $error_info : __('WordPress wp_mail() returned false. Please check host, port, and authentication credentials.', 'nymia');
        wp_send_json_error(array(
            'message' => __('Email delivery failed.', 'nymia'),
            'debug'   => $debug_msg
        ));
    }
}
add_action('wp_ajax_nymia_send_test_email', 'nymia_send_test_email_handler');

/**
 * GENERATE VERIFICATION CODE
 * ---------------------------
 * Creates a random 6-digit verification code for email verification
 * @return string 6-digit verification code
 */
function nymia_generate_verification_code() {
    return sprintf('%06d', mt_rand(100000, 999999));
} // END: nymia_generate_verification_code()

/**
 * SEND VERIFICATION EMAIL
 * ------------------------
 * Sends verification code to user's email address
 * @param string $email User's email address
 * @param string $verification_code 6-digit verification code
 * @return bool True on success, false on failure
 */
function nymia_send_verification_email($email, $verification_code) {
    $subject = 'Verify Your Email - Aanur';
    $message = "Hello!\n\n";
    $message .= "Thank you for signing up with Aanur!\n\n";
    $message .= "Your verification code is: " . $verification_code . "\n\n";
    $message .= "Please enter this code on the verification page to complete your registration.\n\n";
    $message .= "If you did not request this, please ignore this email.\n\n";
    $message .= "Best regards,\nThe Aanur Team";
    
    $headers = array('Content-Type: text/plain; charset=UTF-8');
    
    return wp_mail($email, $subject, $message, $headers);
} // END: nymia_send_verification_email()

/**
 * USER REGISTRATION HANDLER (With Email Verification)
 * -----------------------------------------------------
 * Processes new user registrations with email verification
 * Validates: passwords match, password length, username length, email validity
 * Sends verification code via email
 * Stores verification data temporarily for verification step
 * Hooks into: admin_post_nymia_user_register
 */
function nymia_user_register_handler() {
    // SECURITY: Verify nonce
    if (!isset($_POST['nymia_register_nonce']) || !wp_verify_nonce($_POST['nymia_register_nonce'], 'nymia_register')) {
        wp_safe_redirect(add_query_arg(array('registration' => 'error', 'error' => urlencode('Security check failed. Please try again!')), home_url('/login/')));
        exit;
    }
    
    // GET: Form data and sanitize
    $username = sanitize_user($_POST['username']);
    $email = sanitize_email($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    // Languages selection (optional multi-select)
    $languages = array();
    if (isset($_POST['languages'])) {
        $lang_input = $_POST['languages'];
        if (is_array($lang_input)) {
            $languages = array_map('sanitize_text_field', $lang_input);
        } else {
            $languages = array(sanitize_text_field($lang_input));
        }
    }
    
    // VALIDATE: Passwords must match
    if ($password !== $confirm_password) {
        wp_safe_redirect(add_query_arg(array('registration' => 'error', 'error' => urlencode('Passwords do not match!')), home_url('/login/')));
        exit;
    }
    
    // VALIDATE: Password must be at least 6 characters
    if (strlen($password) < 6) {
        wp_safe_redirect(add_query_arg(array('registration' => 'error', 'error' => urlencode('Password must be at least 6 characters long!')), home_url('/login/')));
        exit;
    }
    
    // VALIDATE: Username must be at least 4 characters
    if (empty($username) || strlen($username) < 4) {
        wp_safe_redirect(add_query_arg(array('registration' => 'error', 'error' => urlencode('Username must be at least 4 characters long!')), home_url('/login/')));
        exit;
    }
    
    // VALIDATE: Email must be valid
    if (!is_email($email)) {
        wp_safe_redirect(add_query_arg(array('registration' => 'error', 'error' => urlencode('Please enter a valid email address!')), home_url('/login/')));
        exit;
    }
    
    // VALIDATE: Check if username already exists
    if (username_exists($username)) {
        wp_safe_redirect(add_query_arg(array('registration' => 'error', 'error' => urlencode('Username already exists. Please choose another one!')), home_url('/login/')));
        exit;
    }
    
    // VALIDATE: Check if email already exists
    if (email_exists($email)) {
        wp_safe_redirect(add_query_arg(array('registration' => 'error', 'error' => urlencode('Email already registered. Please login instead!')), home_url('/login/')));
        exit;
    }

    // CHECK: If email verification is enabled
    $email_verification_enabled = get_option('nymia_enable_email_verification', '1');
    
    if ($email_verification_enabled === '1') {
        // GENERATE: Verification code and key
        $verification_code = nymia_generate_verification_code();
        $verification_key = wp_generate_password(32, false);
        $verification_expiry = (int) get_option('nymia_verification_code_expiry', 15);

        // CREATE: WordPress user with unverified flag
        $user_id = wp_create_user($username, $password, $email);
        if (is_wp_error($user_id)) {
            wp_safe_redirect(add_query_arg(array('registration' => 'error', 'error' => urlencode($user_id->get_error_message())), home_url('/login/')));
            exit;
        }

        $user_obj = new WP_User($user_id);
        $user_obj->set_role('subscriber');
        if (!empty($languages)) {
            update_user_meta($user_id, 'preferred_languages', $languages);
        }

        // Mark as unverified and save verification code/key
        update_user_meta($user_id, 'email_verified', '0');
        update_user_meta($user_id, 'verification_code', $verification_code);
        update_user_meta($user_id, 'verification_key', $verification_key);
        update_user_meta($user_id, 'verification_expiry', time() + ($verification_expiry * MINUTE_IN_SECONDS));

        // Store in transient for fast URL lookup
        $verification_data = array(
            'user_id'           => $user_id,
            'username'          => $username,
            'email'             => $email,
            'verification_code' => $verification_code,
            'time'              => time()
        );
        set_transient('nymia_vkey_' . $verification_key, $verification_data, max(60, $verification_expiry) * MINUTE_IN_SECONDS);

        // SEND: Verification email
        nymia_send_verification_email($email, $verification_code);

        // REDIRECT: To verify-email page with the key (Do not auto login unverified user)
        wp_safe_redirect(add_query_arg('key', $verification_key, home_url('/verify-email/')));
        exit;
    } else {
        // Direct creation without verification
        $user_id = wp_create_user($username, $password, $email);
        if (is_wp_error($user_id)) {
            wp_safe_redirect(add_query_arg(array('registration' => 'error', 'error' => urlencode($user_id->get_error_message())), home_url('/login/')));
            exit;
        }

        $user_obj = new WP_User($user_id);
        $user_obj->set_role('subscriber');
        if (!empty($languages)) {
            update_user_meta($user_id, 'preferred_languages', $languages);
        }
        update_user_meta($user_id, 'email_verified', '1');

        // AUTO-LOGIN
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id, true, is_ssl());

        wp_safe_redirect(home_url('/?registration=success'));
        exit;
    }
} // END: nymia_user_register_handler()
add_action('admin_post_nymia_user_register', 'nymia_user_register_handler');
add_action('admin_post_nopriv_nymia_user_register', 'nymia_user_register_handler');

/**
 * EMAIL VERIFICATION HANDLER
 * ---------------------------
 * Verifies the email verification code and marks user as verified
 * Hooks into: admin_post_nymia_verify_email
 */
function nymia_verify_email_handler() {
    // SECURITY: Verify nonce
    if (!isset($_POST['nymia_verify_nonce']) || !wp_verify_nonce($_POST['nymia_verify_nonce'], 'nymia_verify_email')) {
        wp_safe_redirect(home_url('/verify-email/?error=security'));
        exit;
    }
    
    // GET: Verification key and code
    $verification_key = sanitize_text_field($_POST['verification_key'] ?? '');
    $entered_code = sanitize_text_field($_POST['verification_code'] ?? '');
    
    if (empty($verification_key) || empty($entered_code)) {
        wp_safe_redirect(home_url('/verify-email/?key=' . urlencode($verification_key) . '&error=missing'));
        exit;
    }
    
    // GET: Stored verification data from transient or user meta
    $verification_data = get_transient('nymia_vkey_' . $verification_key);
    $user_id = 0;
    $stored_code = '';

    if ($verification_data && is_array($verification_data)) {
        $user_id = (int) ($verification_data['user_id'] ?? 0);
        $stored_code = $verification_data['verification_code'] ?? '';
    }

    if (!$user_id) {
        $users = get_users(array(
            'meta_key'   => 'verification_key',
            'meta_value' => $verification_key,
            'number'     => 1,
            'fields'     => 'ID'
        ));
        if (!empty($users)) {
            $user_id = (int) $users[0];
            $stored_code = get_user_meta($user_id, 'verification_code', true);
        }
    }
    
    if (!$user_id || empty($stored_code)) {
        wp_safe_redirect(home_url('/verify-email/?key=' . urlencode($verification_key) . '&error=expired'));
        exit;
    }
    
    // VALIDATE: Verification code
    if (trim($stored_code) !== trim($entered_code)) {
        wp_safe_redirect(home_url('/verify-email/?key=' . urlencode($verification_key) . '&error=invalid'));
        exit;
    }
    
    // MARK: User as verified
    update_user_meta($user_id, 'email_verified', '1');
    delete_user_meta($user_id, 'verification_code');
    delete_user_meta($user_id, 'verification_key');
    delete_user_meta($user_id, 'verification_expiry');
    delete_transient('nymia_vkey_' . $verification_key);
    
    // AUTO-LOGIN: Log in the verified user
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id, true, is_ssl());
    
    // REDIRECT: To home or login success
    wp_safe_redirect(home_url('/login/?verified=1'));
    exit;
} // END: nymia_verify_email_handler()
add_action('admin_post_nymia_verify_email', 'nymia_verify_email_handler');
add_action('admin_post_nopriv_nymia_verify_email', 'nymia_verify_email_handler');

/**
 * RESEND VERIFICATION CODE
 * -------------------------
 * Resends the verification code to the user's email
 * Hooks into: admin_post_nymia_resend_code
 */
function nymia_resend_verification_code_handler() {
    // SECURITY: Verify nonce
    if (!isset($_POST['nymia_resend_nonce']) || !wp_verify_nonce($_POST['nymia_resend_nonce'], 'nymia_resend_code')) {
        wp_safe_redirect(home_url('/verify-email/?error=security'));
        exit;
    }
    
    $verification_key = sanitize_text_field($_POST['verification_key'] ?? '');
    if (empty($verification_key)) {
        wp_safe_redirect(home_url('/login/?registration=error&error=invalid'));
        exit;
    }
    
    $verification_data = get_transient('nymia_vkey_' . $verification_key);
    $user_id = 0;
    $email = '';

    if ($verification_data && is_array($verification_data)) {
        $user_id = (int) ($verification_data['user_id'] ?? 0);
        $email = $verification_data['email'] ?? '';
    }

    if (!$user_id) {
        $users = get_users(array(
            'meta_key'   => 'verification_key',
            'meta_value' => $verification_key,
            'number'     => 1
        ));
        if (!empty($users)) {
            $user = $users[0];
            $user_id = (int) $user->ID;
            $email = $user->user_email;
        }
    }
    
    if (!$user_id || empty($email)) {
        wp_safe_redirect(home_url('/verify-email/?key=' . urlencode($verification_key) . '&error=expired'));
        exit;
    }
    
    // GENERATE: New verification code
    $verification_code = nymia_generate_verification_code();
    $verification_expiry = (int) get_option('nymia_verification_code_expiry', 15);
    
    update_user_meta($user_id, 'verification_code', $verification_code);
    update_user_meta($user_id, 'verification_expiry', time() + ($verification_expiry * MINUTE_IN_SECONDS));

    if (is_array($verification_data)) {
        $verification_data['verification_code'] = $verification_code;
        $verification_data['time'] = time();
        set_transient('nymia_vkey_' . $verification_key, $verification_data, max(60, $verification_expiry) * MINUTE_IN_SECONDS);
    }
    
    // SEND: New verification email
    $email_sent = nymia_send_verification_email($email, $verification_code);
    
    if ($email_sent) {
        wp_safe_redirect(home_url('/verify-email/?key=' . urlencode($verification_key) . '&resent=1'));
    } else {
        wp_safe_redirect(home_url('/verify-email/?key=' . urlencode($verification_key) . '&error=send'));
    }
    exit;
} // END: nymia_resend_verification_code_handler()
add_action('admin_post_nymia_resend_code', 'nymia_resend_verification_code_handler');
add_action('admin_post_nopriv_nymia_resend_code', 'nymia_resend_verification_code_handler');

/**
 * VERIFY EMAIL FROM PROFILE
 * --------------------------
 * Handles email verification from profile page
 * Hooks into: admin_post_nymia_verify_profile_email
 */
function nymia_verify_profile_email_handler() {
    $is_ajax = wp_doing_ajax() || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

    // SECURITY: Verify nonce
    if (!isset($_POST['nymia_verify_profile_nonce']) || !wp_verify_nonce($_POST['nymia_verify_profile_nonce'], 'nymia_verify_profile_email')) {
        if ($is_ajax) {
            wp_send_json_error(array('message' => __('Security verification failed. Please refresh the page and try again.', 'nymia')));
        }
        wp_redirect(home_url('/profile/?verify=security'));
        exit;
    }
    
    // GET: User ID and code (fallback to logged in user if empty)
    $user_id = !empty($_POST['user_id']) ? intval($_POST['user_id']) : get_current_user_id();
    $entered_code = sanitize_text_field($_POST['verification_code'] ?? '');
    
    if (empty($user_id) || empty($entered_code)) {
        if ($is_ajax) {
            wp_send_json_error(array('message' => __('Please enter your 6-digit verification code.', 'nymia')));
        }
        wp_redirect(home_url('/profile/?verify=missing'));
        exit;
    }

    if ($user_id !== get_current_user_id() && !current_user_can('manage_options')) {
        if ($is_ajax) {
            wp_send_json_error(array('message' => __('You do not have permission to verify this account.', 'nymia')));
        }
        wp_redirect(home_url('/profile/?verify=security'));
        exit;
    }
    
    // GET: Stored verification code
    $stored_code = get_user_meta($user_id, 'verification_code', true);

    // Fallback: Check transient if not in user meta
    if (empty($stored_code)) {
        $vkey = get_user_meta($user_id, 'verification_key', true);
        if ($vkey) {
            $vdata = get_transient('nymia_vkey_' . $vkey);
            if (!empty($vdata['verification_code'])) {
                $stored_code = $vdata['verification_code'];
            }
        }
    }
    
    // VALIDATE: Verification code
    if (empty($stored_code) || trim($stored_code) !== trim($entered_code)) {
        if ($is_ajax) {
            wp_send_json_error(array('message' => __('Invalid or expired verification code. Please check your email or click Resend Code.', 'nymia')));
        }
        wp_redirect(home_url('/profile/?verify=invalid'));
        exit;
    }
    
    // MARK: User as verified
    update_user_meta($user_id, 'email_verified', '1');
    
    // DELETE: Verification code and expiry
    delete_user_meta($user_id, 'verification_code');
    delete_user_meta($user_id, 'verification_expiry');
    delete_user_meta($user_id, 'verification_key');
    
    if ($is_ajax) {
        wp_send_json_success(array('message' => __('Email verified successfully!', 'nymia')));
    }

    // REDIRECT: Back to profile with success
    wp_redirect(home_url('/profile/?verify=success'));
    exit;
} // END: nymia_verify_profile_email_handler()
add_action('admin_post_nymia_verify_profile_email', 'nymia_verify_profile_email_handler');
add_action('wp_ajax_nymia_verify_profile_email', 'nymia_verify_profile_email_handler');

/**
 * RESEND VERIFICATION CODE FROM PROFILE
 * -------------------------------------
 * Resends verification code to user's email from profile page
 * Hooks into: wp_ajax_nymia_resend_profile_code
 */
function nymia_resend_profile_code_handler() {
    // SECURITY: Verify nonce
    check_ajax_referer('nymia_resend_profile_code', 'nymia_resend_profile_nonce');
    
    $user_id = !empty($_POST['user_id']) ? intval($_POST['user_id']) : get_current_user_id();
    
    if (!$user_id) {
        wp_send_json_error(array('message' => 'Invalid request'));
        return;
    }
    
    // GET: User data
    $user = get_userdata($user_id);
    
    if (!$user) {
        wp_send_json_error(array('message' => 'User not found'));
        return;
    }
    
    // GENERATE: New verification code
    $verification_code = nymia_generate_verification_code();
    
    // UPDATE: Verification code
    update_user_meta($user_id, 'verification_code', $verification_code);
    
    // GET: Expiry time from settings
    $verification_expiry = get_option('nymia_verification_code_expiry', 15);
    update_user_meta($user_id, 'verification_expiry', time() + ($verification_expiry * MINUTE_IN_SECONDS));
    
    // SEND: Verification email
    $email_sent = nymia_send_verification_email($user->user_email, $verification_code);
    
    if ($email_sent) {
        wp_send_json_success(array('message' => 'Verification code resent successfully to ' . $user->user_email));
    } else {
        wp_send_json_error(array('message' => 'Failed to send email'));
    }
} // END: nymia_resend_profile_code_handler()
add_action('wp_ajax_nymia_resend_profile_code', 'nymia_resend_profile_code_handler');

/**
 * SEND PHONE / WHATSAPP VERIFICATION CODE
 * ---------------------------------------
 * Generates and sends a 6-digit verification code for user's phone number
 * Hooks into: wp_ajax_nymia_send_profile_phone_code
 */
function nymia_send_profile_phone_code_handler() {
    check_ajax_referer('nymia_verify_phone_action', 'nonce');
    
    $user_id = !empty($_POST['user_id']) ? intval($_POST['user_id']) : get_current_user_id();
    if (!$user_id) {
        wp_send_json_error(array('message' => __('Invalid user.', 'nymia')));
    }
    
    $user = get_userdata($user_id);
    if (!$user) {
        wp_send_json_error(array('message' => __('User not found.', 'nymia')));
    }

    $phone = get_user_meta($user_id, '_nymia_whatsapp_phone', true) 
        ?: get_user_meta($user_id, 'phone', true) 
        ?: get_user_meta($user_id, 'whatsapp', true);

    if (empty($phone)) {
        wp_send_json_error(array('message' => __('Please enter your phone number in Edit Profile before verifying.', 'nymia')));
    }

    // Generate 6-digit numeric verification code
    $phone_code = strval(wp_rand(100000, 999999));
    update_user_meta($user_id, 'phone_verification_code', $phone_code);
    update_user_meta($user_id, 'phone_verification_expiry', time() + (15 * MINUTE_IN_SECONDS));

    // Send email copy so the code is guaranteed to reach the user
    $subject = sprintf(__('[%s] Your Phone Verification Code: %s', 'nymia'), get_bloginfo('name'), $phone_code);
    $message = sprintf(
        __("Hello %s,\n\nYour 6-digit verification code to verify your WhatsApp/Phone number (%s) is:\n\n%s\n\nThis verification code will expire in 15 minutes.\n\nThank you,\n%s Team", 'nymia'),
        $user->display_name,
        $phone,
        $phone_code,
        get_bloginfo('name')
    );
    wp_mail($user->user_email, $subject, $message);

    // Trigger action for SMS/WhatsApp API providers
    do_action('nymia_send_phone_verification_sms', $user_id, $phone, $phone_code);

    wp_send_json_success(array(
        'message' => sprintf(__('Verification code sent! We also emailed a backup code to %s.', 'nymia'), $user->user_email),
        'phone'   => $phone,
    ));
}
add_action('wp_ajax_nymia_send_profile_phone_code', 'nymia_send_profile_phone_code_handler');

/**
 * VERIFY PHONE / WHATSAPP NUMBER
 * ------------------------------
 * Validates the 6-digit code and marks phone as verified
 * Hooks into: wp_ajax_nymia_verify_profile_phone
 */
function nymia_verify_profile_phone_handler() {
    check_ajax_referer('nymia_verify_phone_action', 'nonce');
    
    $user_id = !empty($_POST['user_id']) ? intval($_POST['user_id']) : get_current_user_id();
    $entered_code = sanitize_text_field($_POST['phone_code'] ?? '');

    if (!$user_id || empty($entered_code)) {
        wp_send_json_error(array('message' => __('Please enter the 6-digit phone verification code.', 'nymia')));
    }

    if ($user_id !== get_current_user_id() && !current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Unauthorized request.', 'nymia')));
    }

    $stored_code = get_user_meta($user_id, 'phone_verification_code', true);
    $expiry = (int) get_user_meta($user_id, 'phone_verification_expiry', true);

    if (empty($stored_code) || trim($stored_code) !== trim($entered_code) || ($expiry > 0 && time() > $expiry)) {
        wp_send_json_error(array('message' => __('Invalid or expired phone verification code. Please click "Send Verification Code" to request a new code.', 'nymia')));
    }

    // Mark phone as verified
    update_user_meta($user_id, 'phone_verified', '1');
    update_user_meta($user_id, '_nymia_phone_verified', '1');
    delete_user_meta($user_id, 'phone_verification_code');
    delete_user_meta($user_id, 'phone_verification_expiry');

    wp_send_json_success(array('message' => __('Phone number verified successfully!', 'nymia')));
}
add_action('wp_ajax_nymia_verify_profile_phone', 'nymia_verify_profile_phone_handler');

// ==========================================
// EBOOK BOOKMARK FUNCTIONALITY
// ==========================================
/**
 * Toggle ebook bookmark
 * Add or remove ebook from user's bookmarks
 */
function nymia_toggle_ebook_bookmark() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to bookmark ebooks.', 'nymia')), 401);
        return;
    }

    check_ajax_referer('nymia_ebook_bookmark', 'nonce');

    $ebook_id = isset($_POST['ebook_id']) ? sanitize_text_field($_POST['ebook_id']) : '';
    if (empty($ebook_id)) {
        wp_send_json_error(array('message' => __('Invalid ebook ID.', 'nymia')));
        return;
    }

    $user_id = get_current_user_id();
    $bookmarks = get_user_meta($user_id, '_nymia_ebook_bookmarks', true);
    $bookmarks = is_array($bookmarks) ? $bookmarks : array();

    $is_bookmarked = in_array($ebook_id, $bookmarks);

    if ($is_bookmarked) {
        // Remove bookmark
        $bookmarks = array_values(array_filter($bookmarks, function($id) use ($ebook_id) {
            return $id !== $ebook_id;
        }));
        $message = __('Bookmark removed.', 'nymia');
    } else {
        // Add bookmark
        if (!in_array($ebook_id, $bookmarks)) {
            $bookmarks[] = $ebook_id;
        }
        $message = __('Bookmark added.', 'nymia');
    }

    update_user_meta($user_id, '_nymia_ebook_bookmarks', $bookmarks);

    wp_send_json_success(array(
        'message' => $message,
        'is_bookmarked' => !$is_bookmarked,
        'bookmark_count' => count($bookmarks)
    ));
}
add_action('wp_ajax_nymia_toggle_ebook_bookmark', 'nymia_toggle_ebook_bookmark');

/**
 * Get user's bookmarked ebooks
 */
function nymia_get_user_ebook_bookmarks() {
    if (!is_user_logged_in()) {
        return array();
    }

    $user_id = get_current_user_id();
    $bookmarks = get_user_meta($user_id, '_nymia_ebook_bookmarks', true);
    return is_array($bookmarks) ? $bookmarks : array();
}

/**
 * Check if ebook is bookmarked by current user
 */
function nymia_is_ebook_bookmarked($ebook_id) {
    if (!is_user_logged_in()) {
        return false;
    }

    $user_id = get_current_user_id();
    $bookmarks = get_user_meta($user_id, '_nymia_ebook_bookmarks', true);
    $bookmarks = is_array($bookmarks) ? $bookmarks : array();
    
    return in_array($ebook_id, $bookmarks);
}

// ==========================================
// ACCESS CONTROL
// ==========================================
/**
 * RESTRICT PAGE ACCESS
 * --------------------
 * Redirects non-logged-in users to home page (login form)
 * Protects all pages - users must login to see anything
 * Hooks into: template_redirect
 */
function nymia_restrict_page_access() {
    // CHECK: If user is not logged in and trying to access protected pages
    if (!is_user_logged_in() && !is_admin()) {
        // ALLOW: Access to admin, wp-login, and public pages
        $request_uri = $_SERVER['REQUEST_URI'];
        if (strpos($request_uri, 'wp-admin') === false && 
            strpos($request_uri, 'wp-login.php') === false) {
            
            // PROTECT: Only restrict access to pages that require login
            // Allow: front page, home, single-audio, single-ebook, single-post, audio, ebook, policies, login, page-login, dashboard, services, gigs, checkout, help, contact
            $public_pages = array('single-audio', 'single-ebook', 'single-post', 'audio', 'ebook', 'policies', 'login', 'page-login', 'dashboard', 'services', 'gigs', 'checkout', 'help', 'contact');
            $is_public_page = false;
            foreach ($public_pages as $public_page) {
                if (strpos($request_uri, $public_page) !== false) {
                    $is_public_page = true;
                    break;
                }
            }
            
            // RESTRICT: Only restrict access to protected pages (earnings, create, profile, etc.)
            if (!$is_public_page && !is_front_page() && !is_home()) {
                $protected_pages = array('earnings', 'create', 'profile', 'privacy');
                $is_protected = false;
                foreach ($protected_pages as $protected_page) {
                    if (strpos($request_uri, $protected_page) !== false) {
                        $is_protected = true;
                        break;
                    }
                }
                
                // Redirect protected pages to login
                if ($is_protected) {
                    wp_redirect(nymia_get_login_url(home_url($_SERVER['REQUEST_URI'])));
                    exit;
                }
            }
        }
    }
} // END: nymia_restrict_page_access()
add_action('template_redirect', 'nymia_restrict_page_access');

/**
 * FORCE TEMPLATE FOR SINGLE AUDIO PAGE
 * ------------------------------------
 * Ensures page-single-audio.php is used for the single-audio page
 */
function nymia_force_single_audio_template($template) {
    global $post;
    
    if (is_page() && $post) {
        // Check if this is the single-audio page
        if ($post->post_name === 'single-audio') {
            $single_audio_template = get_template_directory() . '/page-single-audio.php';
            if (file_exists($single_audio_template)) {
                return $single_audio_template;
            }
        }
        // Check if this is the single-ebook page
        elseif ($post->post_name === 'single-ebook') {
            $single_ebook_template = get_template_directory() . '/page-single-ebook.php';
            if (file_exists($single_ebook_template)) {
                return $single_ebook_template;
            }
        }
        // Check if this is the single-post page
        elseif ($post->post_name === 'single-post') {
            $single_post_template = get_template_directory() . '/page-single-post.php';
            if (file_exists($single_post_template)) {
                return $single_post_template;
            }
        }
    }
    
    return $template;
}
add_filter('page_template', 'nymia_force_single_audio_template');

/**
 * REDIRECT LOGGED-IN USERS
 * -------------------------
 * (Currently unused - placeholders for future implementation)
 */
function nymia_redirect_logged_in_users() {
    // No redirect needed - logged in users should see content
} // END: nymia_redirect_logged_in_users()

/**
 * CUSTOM LOGIN REDIRECT
 * ----------------------
 * Redirects users to dashboard after successful login
 * Hooks into: login_redirect filter
 */
function nymia_custom_login_redirect($redirect_to, $requested_redirect_to, $user) {
    // REDIRECT: To dashboard if no login errors
    if (!isset($user->errors)) {
        return home_url('/dashboard');
    }
    return $redirect_to;
} // END: nymia_custom_login_redirect()
add_filter('login_redirect', 'nymia_custom_login_redirect', 10, 3);

/**
 * CREATE LOGIN PAGE
 * -----------------
 * Creates the login page on theme activation
 * Hooks into: after_setup_theme
 */
function nymia_create_login_page() {
    $login_page = get_page_by_path('page-login');
    
    if (!$login_page) {
        $page_data = array(
            'post_title'    => 'Login / Signup',
            'post_content'  => 'Login and signup page.',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_name'     => 'page-login',
            'post_author'   => 1,
            'page_template' => 'page-login.php',
        );
        
        $login_id = wp_insert_post($page_data);
        
        if ($login_id) {
            update_post_meta($login_id, '_wp_page_template', 'page-login.php');
        }
    }
} // END: nymia_create_login_page()
add_action('after_setup_theme', 'nymia_create_login_page');

/**
 * CREATE LOGIN PAGE ON ACTIVATION
 * --------------------------------
 * Runs login page creation when theme is activated
 * Hooks into: after_switch_theme
 */
function nymia_create_login_page_on_activation() {
    nymia_create_login_page();
} // END: nymia_create_login_page_on_activation()
add_action('after_switch_theme', 'nymia_create_login_page_on_activation');

// ==========================================
// PROFILE MANAGEMENT (AJAX)
// ==========================================
/**
 * HANDLE PROFILE UPDATE VIA AJAX
 * -------------------------------
 * Processes profile updates including:
 * - Display name, email, website
 * - Phone, location, description
 * - Profile avatar and cover image uploads
 * - Social media links (Facebook, Twitter, LinkedIn, GitHub)
 * Hooks into: wp_ajax_nymia_update_profile
 */
function nymia_update_profile_handler() {
    // SECURITY: Verify AJAX nonce
    check_ajax_referer('nymia_profile_update', 'nonce');
    
    // CHECK: User must be logged in
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'You must be logged in to update your profile.'));
        return;
    }
    
    // GET: Current user data
    $current_user = wp_get_current_user();
    $user_id = $current_user->ID;
    
    // ========================================
    // HANDLE PROFILE AVATAR UPLOAD
    // ========================================
    if (isset($_FILES['profile_avatar']) && $_FILES['profile_avatar']['error'] == UPLOAD_ERR_OK) {
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        
        $upload_overrides = array('test_form' => false);
        $uploaded = wp_handle_upload($_FILES['profile_avatar'], $upload_overrides);
        
        if ($uploaded && !isset($uploaded['error'])) {
            // SAVE: Avatar URL to user meta
            update_user_meta($user_id, 'custom_avatar', $uploaded['url']);
        }
    }
    
    // ========================================
    // HANDLE COVER IMAGE UPLOAD
    // ========================================
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == UPLOAD_ERR_OK) {
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        
        $upload_overrides = array('test_form' => false);
        $uploaded = wp_handle_upload($_FILES['cover_image'], $upload_overrides);
        
        if ($uploaded && !isset($uploaded['error'])) {
            // SAVE: Cover image URL to user meta
            update_user_meta($user_id, 'cover_image', $uploaded['url']);
        }
    }
    
    // ========================================
    // UPDATE USER DATA
    // ========================================
    // Update display name
    if (isset($_POST['display_name'])) {
        $display_name = sanitize_text_field($_POST['display_name']);
        wp_update_user(array('ID' => $user_id, 'display_name' => $display_name));
    }
    
    // UPDATE: Email address
    if (isset($_POST['user_email'])) {
        $user_email = sanitize_email($_POST['user_email']);
        if (is_email($user_email)) {
            wp_update_user(array('ID' => $user_id, 'user_email' => $user_email));
        }
    }
    
    // UPDATE: Website URL
    if (isset($_POST['user_url'])) {
        $user_url = esc_url_raw($_POST['user_url']);
        wp_update_user(array('ID' => $user_id, 'user_url' => $user_url));
    }
    
    // UPDATE: Description/Bio
    if (isset($_POST['description'])) {
        $description = sanitize_textarea_field($_POST['description']);
        update_user_meta($user_id, 'description', $description);
    }
    
    // UPDATE: Phone number
    if (isset($_POST['phone'])) {
        $phone = sanitize_text_field($_POST['phone']);
        $old_phone = get_user_meta($user_id, 'phone', true) ?: get_user_meta($user_id, '_nymia_whatsapp_phone', true);
        if ($old_phone !== $phone && !empty($old_phone)) {
            update_user_meta($user_id, 'phone_verified', '0');
            update_user_meta($user_id, '_nymia_phone_verified', '0');
        }
        update_user_meta($user_id, 'phone', $phone);
        update_user_meta($user_id, '_nymia_whatsapp_phone', $phone);
    }
    
    // UPDATE: Location
    if (isset($_POST['location'])) {
        $location = sanitize_text_field($_POST['location']);
        update_user_meta($user_id, 'location', $location);
    }
    
    // ========================================
    // UPDATE SOCIAL MEDIA LINKS
    // ========================================
    if (isset($_POST['facebook'])) {
        update_user_meta($user_id, 'facebook', esc_url_raw($_POST['facebook']));
    }
    if (isset($_POST['twitter'])) {
        update_user_meta($user_id, 'twitter', esc_url_raw($_POST['twitter']));
    }
    if (isset($_POST['linkedin'])) {
        update_user_meta($user_id, 'linkedin', esc_url_raw($_POST['linkedin']));
    }
    if (isset($_POST['github'])) {
        update_user_meta($user_id, 'github', esc_url_raw($_POST['github']));
    }
    
    // RETURN: Success response
    wp_send_json_success(array('message' => 'Profile updated successfully!'));
} // END: nymia_update_profile_handler()
add_action('wp_ajax_nymia_update_profile', 'nymia_update_profile_handler');

// ==========================================
// HELPER FUNCTIONS
// ==========================================

/**
 * GET USER PROFILE URL
 * --------------------
 * Returns the URL to view a user's profile
 * 
 * @param int $user_id User ID
 * @return string Profile URL
 */
function nymia_get_user_profile_url($user_id) {
    if (!$user_id) {
        return home_url('/profile/');
    }
    
    // GET: User by ID to get username
    $user = get_user_by('ID', $user_id);
    if (!$user) {
        return home_url('/profile/');
    }
    
    // USE: Username in URL instead of user_id
    $username = $user->user_login;
    return add_query_arg('username', $username, home_url('/profile/'));
}

/**
 * Format a user record for the admin dashboard tables.
 *
 * @param WP_User $wp_user           User object.
 * @param int     $current_admin_id  Current admin ID.
 * @param bool    $can_promote       Whether current admin can promote users.
 * @param bool    $can_delete_users  Whether current admin can delete users.
 * @param bool    $can_edit_users    Whether current admin can edit users.
 *
 * @return array
 */
function nymia_format_admin_user_entry($wp_user, $current_admin_id = 0, $can_promote = false, $can_delete_users = false, $can_edit_users = false) {
    if (!$wp_user instanceof WP_User) {
        return array();
    }

    $role_key = !empty($wp_user->roles) ? strtolower($wp_user->roles[0]) : 'subscriber';
    $display_role = ucwords(str_replace('_', ' ', $role_key));

    if (in_array($role_key, array('administrator', 'author'), true)) {
        $display_role = __('Creator', 'nymia');
    } elseif ($role_key === 'subscriber') {
        $display_role = __('Buyer', 'nymia');
    }

    $status_slug = nymia_get_user_account_status($wp_user->ID);
    $status_label = nymia_get_user_account_status_label($status_slug);

    $is_self = ($wp_user->ID === $current_admin_id);
    $is_admin = user_can($wp_user->ID, 'manage_options');

    $can_manage_status = $can_promote && !$is_self && !$is_admin;
    $can_delete = $can_delete_users && !$is_self && !$is_admin;
    $can_edit = $can_edit_users && !$is_self;

    $joined = $wp_user->user_registered ? date_i18n(get_option('date_format'), strtotime($wp_user->user_registered)) : '';

    return array(
        'user_id'            => $wp_user->ID,
        'avatar'             => get_avatar_url($wp_user->ID),
        'name'               => $wp_user->display_name ?: $wp_user->user_login,
        'role'               => $display_role,
        'status'             => $status_label,
        'status_slug'        => $status_slug,
        'joined'             => $joined,
        'earnings'           => '-',
        'profile_url'        => nymia_get_user_profile_url($wp_user->ID),
        'admin_url'          => $can_edit ? admin_url('user-edit.php?user_id=' . $wp_user->ID) : '',
        'email'              => $wp_user->user_email,
        'can_manage_status'  => $can_manage_status,
        'can_delete'         => $can_delete,
        'can_edit'           => $can_edit,
        'is_self'            => $is_self,
    );
}

/**
 * Retrieve the stored account status for a given user.
 *
 * @param int $user_id User ID.
 * @return string one of active|suspended|banned
 */
function nymia_get_user_account_status($user_id) {
    $status = get_user_meta($user_id, 'nymia_account_status', true);
    $status = $status ? sanitize_key($status) : 'active';
    $allowed = array('active', 'suspended', 'banned');
    if (!in_array($status, $allowed, true)) {
        $status = 'active';
    }

    if ($status === 'suspended') {
        $expires = (int) get_user_meta($user_id, 'nymia_account_status_expires', true);
        if ($expires && $expires <= current_time('timestamp')) {
            nymia_set_user_account_status($user_id, 'active', null);
            $status = 'active';
        }
    }

    return $status;
}

/**
 * Store the account status for a user.
 *
 * @param int    $user_id User ID.
 * @param string $status  Status slug.
 * @return void
 */
function nymia_set_user_account_status($user_id, $status, $expires_at = null) {
    $status = sanitize_key($status);
    if ($status === 'active' || $status === '') {
        delete_user_meta($user_id, 'nymia_account_status');
        delete_user_meta($user_id, 'nymia_account_status_expires');
    } else {
        update_user_meta($user_id, 'nymia_account_status', $status);
        if (!empty($expires_at)) {
            update_user_meta($user_id, 'nymia_account_status_expires', (int) $expires_at);
        } else {
            delete_user_meta($user_id, 'nymia_account_status_expires');
        }
    }
    update_user_meta($user_id, 'nymia_account_status_changed', current_time('mysql'));
}

/**
 * Human readable label for account status.
 *
 * @param string $status Status slug.
 * @return string
 */
function nymia_get_user_account_status_label($status) {
    $status = sanitize_key($status);
    switch ($status) {
        case 'suspended':
            return __('Suspended', 'nymia');
        case 'banned':
            return __('Banned', 'nymia');
        default:
            return __('Active', 'nymia');
    }
}

/**
 * Prevent suspended or banned users from authenticating.
 */
function nymia_block_inactive_logins($user, $username, $password) {
    if ($user instanceof WP_User) {
        $status = nymia_get_user_account_status($user->ID);
        if ($status === 'suspended') {
            return new WP_Error('nymia_account_suspended', __('Your account is suspended. Please contact support.', 'nymia'));
        }
        if ($status === 'banned') {
            return new WP_Error('nymia_account_banned', __('Your account has been banned. Please contact support.', 'nymia'));
        }
    }
    return $user;
}
add_filter('authenticate', 'nymia_block_inactive_logins', 30, 3);

/**
 * Force logout for users whose status becomes inactive while logged in.
 */
function nymia_enforce_account_status() {
    if (!is_user_logged_in()) {
        return;
    }

    $user_id = get_current_user_id();
    $status = nymia_get_user_account_status($user_id);
    if ($status === 'active') {
        return;
    }

    wp_logout();
    wp_redirect(add_query_arg('account_status', $status, home_url('/')));
    exit;
}
add_action('init', 'nymia_enforce_account_status');

/**
 * Send an email to the user about their account status change.
 *
 * @param WP_User $user  User object.
 * @param string  $status Status slug (active|suspended|banned|deleted).
 * @param string  $note   Optional note from admin.
 */
function nymia_send_account_status_email($user, $status, $note = '', $expires_at = null) {
    if (!$user instanceof WP_User || empty($user->user_email)) {
        return;
    }

    $status = sanitize_key($status);
    $site_name = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
    $user_name = $user->display_name ?: $user->user_login;

    switch ($status) {
        case 'suspended':
            $subject = sprintf(__('[%s] Your account has been suspended', 'nymia'), $site_name);
            $intro   = __('Your account has been temporarily suspended by our team. You will not be able to sign in until the suspension is lifted.', 'nymia');
            break;
        case 'banned':
            $subject = sprintf(__('[%s] Your account has been banned', 'nymia'), $site_name);
            $intro   = __('Your account has been permanently banned. You will no longer be able to access the platform.', 'nymia');
            break;
        case 'deleted':
            $subject = sprintf(__('[%s] Your account has been deleted', 'nymia'), $site_name);
            $intro   = __('Your account has been removed from the platform and all associated data has been deleted.', 'nymia');
            break;
        case 'active':
        default:
            $subject = sprintf(__('[%s] Your account has been reactivated', 'nymia'), $site_name);
            $intro   = __('Your account has been reactivated and you can sign in again.', 'nymia');
            break;
    }

    $message_lines = array(
        sprintf(__('Hi %s,', 'nymia'), $user_name),
        '',
        $intro,
    );

    if (!empty($note)) {
        $message_lines[] = '';
        $message_lines[] = __('Message from the Aanur team:', 'nymia');
        $message_lines[] = $note;
    }

    if ($status === 'suspended' && !empty($expires_at)) {
        $message_lines[] = '';
        $message_lines[] = sprintf(
            __('Your account will be reactivated automatically on %s.', 'nymia'),
            wp_date(get_option('date_format') . ' ' . get_option('time_format'), $expires_at)
        );
    }

    $message_lines[] = '';
    $message_lines[] = __('If you have any questions, just reply to this email and we\'ll be happy to help.', 'nymia');
    $message_lines[] = '';
    $message_lines[] = sprintf(__('— %s Team', 'nymia'), $site_name);

    $message = implode("\n", $message_lines);
    $headers = array('Content-Type: text/plain; charset=UTF-8');

    wp_mail($user->user_email, $subject, $message, $headers);
}

/**
 * GET REAL USER SUGGESTIONS
 * -------------------------
 * Returns array of real WordPress users for suggestions
 * Excludes current user from the suggestions
 * 
 * @return array List of user suggestions
 */
/**
 * GET SMART USER SUGGESTIONS (Facebook-like Algorithm)
 * ----------------------------------------------------
 * Suggests users based on:
 * 1. Mutual connections (people you both follow)
 * 2. People who liked/commented on the same posts
 * 3. Popular creators with content
 * 4. People who follow you back
 * 
 * @return array Sorted suggestions with scores
 */
/**
 * UNIFIED GIG SPECIALIST RESOLVER (Single Source of Truth)
 * Resolves consistent specialist/agency details from the gig author or site brand,
 * avoiding inconsistent names or stock portrait photos across templates.
 */
function nymia_get_gig_specialist($gig = array()) {
    $site_name = get_bloginfo('name');
    if (empty($site_name) || $site_name === 'WordPress' || $site_name === 'Dashboard') {
        $site_name = 'Aanur';
    }
    $brand_avatar = get_template_directory_uri() . '/assets/images/favicon.svg';
    if (has_custom_logo()) {
        $logo_src = wp_get_attachment_image_src(get_theme_mod('custom_logo'), 'thumbnail');
        if (!empty($logo_src[0])) {
            $brand_avatar = $logo_src[0];
        }
    }

    $created_by = !empty($gig['created_by']) ? absint($gig['created_by']) : 0;
    if ($created_by > 0) {
        $user = get_userdata($created_by);
        if ($user && !in_array('administrator', (array) $user->roles, true) && strtolower($user->user_login) !== 'admin') {
            $custom_avatar = get_user_meta($user->ID, 'custom_avatar', true);
            $avatar = ($custom_avatar && strpos($custom_avatar, 'anurex.freedev.app') === false)
                ? $custom_avatar
                : get_avatar_url($user->ID, array('size' => 100));
            return array(
                'name'   => $user->display_name ?: $user->user_login,
                'handle' => '@' . $user->user_login,
                'level'  => __('Verified Specialist', 'nymia'),
                'avatar' => $avatar ?: $brand_avatar,
            );
        }
    }

    return array(
        'name'   => $site_name . ' Studio',
        'handle' => '@' . sanitize_title($site_name),
        'level'  => __('Vetted Agency', 'nymia'),
        'avatar' => $brand_avatar,
    );
}

/**
 * UNIFIED GIG METRICS RESOLVER (Single Source of Truth)
 */
function nymia_get_gig_resolved_metrics($gig) {
    $stats = $gig['stats'] ?? (class_exists('Nymia_Marketplace_Gigs') ? Nymia_Marketplace_Gigs::get_gig_stats($gig['id']) : array('orders' => 18, 'reviews' => 14, 'rating' => 4.9));
    if (class_exists('Nymia_Marketplace_Reviews') && !empty($gig['id'])) {
        $gig_trust = Nymia_Marketplace_Reviews::get_gig_trust_metrics($gig['id']);
        if (!empty($gig_trust['total_reviews'])) {
            $stats['rating'] = (float) $gig_trust['avg_rating'];
            $stats['reviews'] = (int) $gig_trust['total_reviews'];
            if (!empty($gig_trust['total_orders'])) {
                $stats['orders'] = (int) $gig_trust['total_orders'];
            }
        }
    }
    return array(
        'rating'  => (float) ($stats['rating'] ?? 4.9),
        'reviews' => (int) ($stats['reviews'] ?? 14),
        'orders'  => (int) ($stats['orders'] ?? 18),
    );
}

/**
 * GET VETTED TOP SERVICES FOR RIGHT SIDEBAR (Synced 1:1 with Marketplace Gigs DB)
 */
function nymia_get_curated_top_sellers() {
    if (!class_exists('Nymia_Marketplace_Gigs')) {
        return array();
    }
    $gigs = Nymia_Marketplace_Gigs::get_all_gigs();
    if (empty($gigs)) {
        return array();
    }

    $vertical_gradients = array(
        'Website Development' => 'linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #3b82f6 100%)',
        'WordPress'           => 'linear-gradient(135deg, #1e3a8a 0%, #0284c7 50%, #0369a1 100%)',
        'UI/UX Design'        => 'linear-gradient(135deg, #312e81 0%, #4f46e5 50%, #7c3aed 100%)',
        'Shopify'             => 'linear-gradient(135deg, #064e3b 0%, #059669 50%, #10b981 100%)',
        'Flutter App'         => 'linear-gradient(135deg, #082f49 0%, #0284c7 50%, #38bdf8 100%)',
        'Graphics Design'     => 'linear-gradient(135deg, #831843 0%, #db2777 50%, #f43f5e 100%)',
        'SEO'                 => 'linear-gradient(135deg, #14532d 0%, #16a34a 50%, #84cc16 100%)',
        'Webflow'             => 'linear-gradient(135deg, #1e1b4b 0%, #4338ca 50%, #3b82f6 100%)',
        'Ads Marketing'       => 'linear-gradient(135deg, #7c2d12 0%, #ea580c 50%, #f97316 100%)',
        'Wix'                 => 'linear-gradient(135deg, #1c1917 0%, #44403c 50%, #f59e0b 100%)',
    );

    $items = array();
    foreach (array_slice($gigs, 0, 4) as $g) {
        $specialist = nymia_get_gig_specialist($g);
        $tiers = $g['pricing_tiers'] ?? array();
        $basic = $tiers['basic'] ?? array();
        $starting_price = !empty($basic['price']) ? (float) $basic['price'] : 50;
        $metrics = nymia_get_gig_resolved_metrics($g);
        $rating = number_format($metrics['rating'], 1);
        $reviews = $metrics['reviews'];
        $slug = !empty($g['slug']) ? $g['slug'] . '/' : '?gig=' . $g['id'];

        $items[] = array(
            'id'             => -intval($g['id']),
            'name'           => $g['title'],
            'username'       => $specialist['name'],
            'title'          => $g['vertical'],
            'badge'          => $g['vertical'],
            'rating'         => $rating . ' (' . $reviews . ')',
            'starting_price' => 'US$' . number_format($starting_price, 0),
            'avatar'         => $specialist['avatar'],
            'image'          => !empty($g['thumbnail_url']) ? $g['thumbnail_url'] : '',
            'gradient'       => $vertical_gradients[$g['vertical']] ?? 'linear-gradient(135deg, #1e1e24 0%, #2b2b36 100%)',
            'link'           => home_url('/services/' . $slug),
        );
    }
    return $items;
}

function nymia_get_real_user_suggestions() {
    $curated = nymia_get_curated_top_sellers();
    
    // Check if there are real active sellers/creators in WordPress (excluding admin, figam, and old domain avatars)
    $current_user = wp_get_current_user();
    $current_user_id = $current_user ? $current_user->ID : 0;
    
    $users = get_users(array(
        'number' => 10,
        'exclude' => array_filter(array($current_user_id)),
        'orderby' => 'registered',
        'order' => 'DESC',
    ));
    
    $real_sellers = array();
    foreach ($users as $u) {
        $login = strtolower($u->user_login);
        // Exclude admin, supper_admin, super_admin, and all administrative staff from suggestions
        if ($login === 'admin' || $login === 'figam' || strpos($login, 'admin') !== false || in_array('administrator', (array)$u->roles) || is_super_admin($u->ID)) {
            continue;
        }
        $custom_avatar = get_user_meta($u->ID, 'custom_avatar', true);
        if ($custom_avatar && strpos($custom_avatar, 'anurex.freedev.app') !== false) {
            continue; // Skip broken legacy domain avatar
        }
        $avatar = $custom_avatar ?: get_avatar_url($u->ID, array('size' => 150));
        $cover = get_user_meta($u->ID, 'cover_photo', true) ?: get_user_meta($u->ID, 'cover_image', true);
        $real_sellers[] = array(
            'id' => intval($u->ID),
            'name' => $u->display_name ?: $u->user_login,
            'username' => '@' . $u->user_login,
            'title' => 'Verified Specialist',
            'badge' => 'Verified',
            'rating' => '',
            'avatar' => $avatar,
            'image' => $cover ?: '',
            'gradient' => 'linear-gradient(135deg, #1f1d2b 0%, #16151f 100%)',
            'link' => nymia_get_user_profile_url($u->ID),
        );
    }
    
    // Merge real sellers with live synced marketplace gigs
    $merged = array_merge($real_sellers, $curated);
    return array_slice($merged, 0, 4);
}

/**
 * AUTO-CLEAN LEGACY AUDIO OVERVIEW TEXT FROM DASHBOARD PAGES
 */
add_action('init', function() {
    static $cleaned = false;
    if ($cleaned) return;
    $cleaned = true;

    // Check if dashboard page still contains legacy audio content text
    $dash_page = get_page_by_path('dashboard');
    if ($dash_page && strpos($dash_page->post_content, 'audio content overview') !== false) {
        wp_update_post(array(
            'ID'           => $dash_page->ID,
            'post_content' => __('Welcome to your Aanur Dashboard. Manage your orders, browse creative services, and collaborate.', 'nymia'),
        ));
    }
});

/**
 * Filter the_content to dynamically clean any lingering "audio content overview" or legacy "Nymia" brand text
 */
add_filter('the_content', function($content) {
    if (strpos($content, 'audio content overview') !== false) {
        $content = str_replace(
            array(
                'Welcome to your Nymia Dashboard. This page contains all your audio content overview.',
                'Welcome to your Aanur Dashboard. This page contains all your audio content overview.',
                'This page contains all your audio content overview.',
                'audio content overview'
            ),
            array(
                __('Welcome to your Aanur Dashboard. Manage your orders, browse creative services, and collaborate.', 'nymia'),
                __('Welcome to your Aanur Dashboard. Manage your orders, browse creative services, and collaborate.', 'nymia'),
                __('Manage your orders, browse creative services, and collaborate.', 'nymia'),
                __('services overview', 'nymia')
            ),
            $content
        );
    }
    if (stripos($content, 'nymia') !== false) {
        $content = preg_replace('/(?<![a-zA-Z0-9_.\-\/])nymia(?![a-zA-Z0-9_\-\/])/i', 'Aanur', $content);
    }
    return $content;
}, 20);
function nymia_get_legacy_scored_suggestions() {
    
    // GET: Current user's following list
    $current_following = get_user_meta($current_user_id, 'nymia_following', true);
    if (!is_array($current_following)) {
        $current_following = array();
    }
    $current_following = array_map('intval', $current_following);
    
    // GET: All users (exclude current user and already following)
    $exclude_users = array_merge(array($current_user_id), $current_following);
    $all_users = get_users(array(
        'number' => 50, // Get more users for better scoring
        'exclude' => $exclude_users,
    ));
    
    // INIT: Suggestions array with scores
    $scored_users = array();
    
    // LOOP: Through users and calculate suggestion scores
    foreach ($all_users as $user) {
        $user_id = intval($user->ID);
        $score = 0;
        $reasons = array();
        
        // 1. MUTUAL CONNECTIONS (High Priority)
        // Check how many mutual friends/connections
        $user_following = get_user_meta($user_id, 'nymia_following', true);
        if (!is_array($user_following)) {
            $user_following = array();
        }
        $user_following = array_map('intval', $user_following);
        
        $mutual_connections = array_intersect($current_following, $user_following);
        $mutual_count = count($mutual_connections);
        if ($mutual_count > 0) {
            $score += ($mutual_count * 20); // 20 points per mutual connection
            $reasons[] = sprintf(__('%d mutual connection(s)', 'nymia'), $mutual_count);
        }
        
        // 2. PEOPLE WHO LIKED/COMMENTED ON SAME POSTS
        // Check social posts liked by both users
        $current_liked_posts = get_user_meta($current_user_id, '_nymia_liked_posts', true);
        $user_liked_posts = get_user_meta($user_id, '_nymia_liked_posts', true);
        
        if (is_array($current_liked_posts) && is_array($user_liked_posts) && !empty($current_liked_posts)) {
            $common_liked = array_intersect($current_liked_posts, $user_liked_posts);
            $common_liked_count = count($common_liked);
            if ($common_liked_count > 0) {
                $score += ($common_liked_count * 10); // 10 points per common like
                if (empty($reasons)) {
                    $reasons[] = __('Liked similar content', 'nymia');
                }
            }
        }
        
        // 3. PEOPLE WHO FOLLOW YOU BACK (Higher Priority)
        $user_followers = get_user_meta($user_id, 'nymia_followers', true);
        if (!is_array($user_followers)) {
            $user_followers = array();
        }
        $user_followers = array_map('intval', $user_followers);
        
        if (in_array($current_user_id, $user_followers)) {
            $score += 50; // High priority - they already follow you
            $reasons[] = __('Follows you', 'nymia');
        }
        
        // 4. POPULAR CREATORS (Content-based)
        // Check if user has audio/ebook/social posts
        $user_has_content = false;
        
        // Check for audio
        $user_audio = get_transient('nymia_user_audio_' . $user_id);
        if ($user_audio && is_array($user_audio) && !empty($user_audio)) {
            $score += 15;
            $user_has_content = true;
        }
        
        // Check for ebooks
        $all_ebooks = get_transient('nymia_all_ebooks');
        if ($all_ebooks && is_array($all_ebooks)) {
            foreach ($all_ebooks as $ebook) {
                if (isset($ebook['user_id']) && intval($ebook['user_id']) === $user_id) {
                    $score += 15;
                    $user_has_content = true;
                    break;
                }
            }
        }
        
        // Check for social posts
        $user_posts = new WP_Query(array(
            'post_type' => 'nymia_social_post',
            'author' => $user_id,
            'posts_per_page' => 1,
            'fields' => 'ids',
        ));
        if ($user_posts->have_posts()) {
            $score += 10;
            $user_has_content = true;
        }
        
        if ($user_has_content && empty($reasons)) {
            $reasons[] = __('Active creator', 'nymia');
        }
        
        // 5. RECENT ACTIVITY BONUS
        // Recent registrations get small bonus
        $registered_time = strtotime($user->user_registered);
        $days_since_registration = (current_time('timestamp') - $registered_time) / DAY_IN_SECONDS;
        if ($days_since_registration < 30) {
            $score += 5; // New users get small boost
        }
        
        // 6. BASE SCORE - Give all users a base score so they appear in suggestions
        // This ensures all users can be suggested, not just those with connections/content
        if ($score === 0) {
            $score = 1; // Base score for all users
        }
        
        // ADD: All users to suggestions (now that we have a base score)
        // We'll sort by score later, so users with connections/content will appear first
        
        // GET: User data
        $user_name = $user->display_name ?: $user->user_login;
        $user_username = '@' . $user->user_login;
            
            // GET: User avatar
            $user_avatar = get_avatar_url($user_id, array('size' => 150));
            $custom_avatar = get_user_meta($user_id, 'custom_avatar', true);
            if ($custom_avatar) {
                $user_avatar = esc_url($custom_avatar);
            }
            
            // GET: Cover image or use placeholder
            $user_cover_image = get_user_meta($user_id, 'cover_image', true);
            $cover_image_url = $user_cover_image;
            
            // FALLBACK: Use random placeholder image from Unsplash
            if (!$cover_image_url) {
                $placeholder_images = array(
                    'https://images.unsplash.com/photo-1524504388940-b1c1722653e1?w=400&h=250&fit=crop',
                    'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=400&h=250&fit=crop',
                    'https://images.unsplash.com/photo-1517841905240-472988babdf9?w=400&h=250&fit=crop',
                    'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=400&h=250&fit=crop',
                    'https://images.unsplash.com/photo-1531746020798-e6953c6e8e04?w=400&h=250&fit=crop',
                );
                $cover_image_url = $placeholder_images[array_rand($placeholder_images)];
            }
            
        // ADD: User to scored suggestions
        $scored_users[] = array(
            'id' => $user_id,
            'image' => esc_url($cover_image_url),
            'avatar' => esc_url($user_avatar),
            'name' => esc_html($user_name),
            'username' => esc_html($user_username),
            'score' => $score,
            'reasons' => $reasons,
        );
    }
    
    // SORT: By score (highest first)
    usort($scored_users, function($a, $b) {
        return $b['score'] - $a['score'];
    });
    
    // LIMIT: Top 3 suggestions
    $suggestions = array_slice($scored_users, 0, 3);
    
    // REMOVE: Score and reasons from final output (keep data clean)
    foreach ($suggestions as $key => $suggestion) {
        unset($suggestions[$key]['score']);
        unset($suggestions[$key]['reasons']);
    }
    
    // DON'T ADD: Placeholder suggestions - just return what we have
    // If there are no suggestions, the template will handle it gracefully
    return $suggestions;
} // END: nymia_get_real_user_suggestions()

/**
 * CHECK IF FOLLOWING USER
 * ------------------------
 * Checks if one user is following another user
 * 
 * @param int $follower_id User ID of follower
 * @param int $following_id User ID of user being followed
 * @return bool True if following, false otherwise
 */
if (!function_exists('nymia_is_following')) {
function nymia_is_following($follower_id, $following_id) {
    if (!$follower_id || !$following_id || $follower_id === $following_id) {
        return false;
    }
    
    // GET: List of users this user is following
    $following_list = get_user_meta($follower_id, 'nymia_following', true);
    
    // CHECK: If list exists and contains the user ID
    if (is_array($following_list)) {
        return in_array($following_id, $following_list);
    }
    
    return false;
} // END: nymia_is_following()
}

/**
 * TOGGLE FOLLOW STATUS
 * --------------------
 * AJAX handler to follow/unfollow a user
 * 
 * Hooks into: wp_ajax_nymia_toggle_follow
 */
if (!function_exists('nymia_toggle_follow_handler')) {
function nymia_toggle_follow_handler() {
    // VERIFY: Nonce for security (before checking login)
    $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
    if (!wp_verify_nonce($nonce, 'nymia_follow_action')) {
        wp_send_json_error(array('message' => 'Security check failed. Please refresh the page.'));
        return;
    }
    
    // CHECK: User is logged in
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'User not logged in'));
        return;
    }
    
    // GET: Current user
    $current_user_id = get_current_user_id();
    
    // GET: Target user by username (preferred) or user_id (backward compatibility)
    $target_username = isset($_POST['username']) ? sanitize_text_field(trim($_POST['username'])) : '';
    $target_user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    
    $target_user = null;
    
    // Try to get user by username first (preferred method)
    if (!empty($target_username)) {
        $target_user = get_user_by('login', $target_username);
    }
    
    // Fallback: Try to get user by ID (backward compatibility)
    if (!$target_user && $target_user_id > 0) {
        $target_user = get_user_by('ID', $target_user_id);
    }
    
    // VALIDATE: Target user exists
    if (!$target_user) {
        wp_send_json_error(array('message' => 'User not found'));
        return;
    }
    
    $target_user_id = intval($target_user->ID);
    
    // VALIDATE: Cannot follow yourself
    if ($target_user_id === $current_user_id) {
        wp_send_json_error(array('message' => 'Cannot follow yourself'));
        return;
    }
    
    // GET: Current following list
    $following_list = get_user_meta($current_user_id, 'nymia_following', true);
    if (!is_array($following_list)) {
        $following_list = array();
    }
    
    // CHECK: If already following
    $is_following = in_array($target_user_id, $following_list);
    
    if ($is_following) {
        // UNFOLLOW: Remove from list
        $following_list = array_diff($following_list, array($target_user_id));
        $action = 'unfollowed';
    } else {
        // FOLLOW: Add to list
        $following_list[] = $target_user_id;
        $action = 'followed';
    }
    
    // UPDATE: Save new following list
    update_user_meta($current_user_id, 'nymia_following', array_values($following_list));
    
    // UPDATE: Follower count for target user
    $target_followers = get_user_meta($target_user_id, 'nymia_followers', true);
    if (!is_array($target_followers)) {
        $target_followers = array();
    }
    
    if ($is_following) {
        // REMOVE: Follower
        $target_followers = array_diff($target_followers, array($current_user_id));
    } else {
        // ADD: Follower
        if (!in_array($current_user_id, $target_followers)) {
            $target_followers[] = $current_user_id;
        }
        
        // CREATE: Notification for the user being followed
        $current_user = get_userdata($current_user_id);
        $current_user_name = $current_user ? $current_user->display_name : 'Someone';
        $current_user_obj = get_userdata($current_user_id);
        $current_username = $current_user_obj ? $current_user_obj->user_login : '';
        $profile_url = !empty($current_username) ? home_url('/profile/?username=' . urlencode($current_username)) : home_url('/profile/');
        $notification_message = $current_user_name . ' started following you';
        
        // Check if notification function exists before calling
        if (function_exists('nymia_create_notification')) {
            nymia_create_notification($target_user_id, 'follow', $notification_message, $profile_url, $current_user_id);
        }
    }
    
    update_user_meta($target_user_id, 'nymia_followers', array_values($target_followers));
    
    // RESPONSE: Send success with new status
    wp_send_json_success(array(
        'action' => $action,
        'is_following' => !$is_following,
        'followers_count' => count($target_followers),
        'following_count' => count($following_list)
    ));
} // END: nymia_toggle_follow_handler()
add_action('wp_ajax_nymia_toggle_follow', 'nymia_toggle_follow_handler');
}


// ==========================================
// CHAT SYSTEM
// ==========================================
/**
 * SEND CHAT MESSAGE (AJAX)
 * Handles sending a chat message between users with attachment support
 */
function nymia_send_chat_message() {
    check_ajax_referer('nymia_chat_action', 'nonce');
    
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'You must be logged in to send messages'));
        return;
    }
    
    $current_user_id = get_current_user_id();
    $recipient_id = isset($_POST['recipient_id']) ? intval($_POST['recipient_id']) : 0;
    $message = isset($_POST['message']) ? sanitize_textarea_field($_POST['message']) : '';
    
    if (!$recipient_id || $recipient_id === $current_user_id) {
        wp_send_json_error(array('message' => 'Invalid recipient'));
        return;
    }
    
    // Check if users follow each other or admin
    if (!current_user_can('manage_options') && !nymia_is_following($current_user_id, $recipient_id) && !nymia_is_following($recipient_id, $current_user_id)) {
        wp_send_json_error(array('message' => 'You can message users you follow or who follow you'));
        return;
    }
    
    // Process file attachments (including images, pasted clipboard screenshots, docs)
    $attachments = array();
    if (!empty($_FILES['chat_attachments']) && is_array($_FILES['chat_attachments']['name'])) {
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        $files = $_FILES['chat_attachments'];
        $count = count($files['name']);
        
        for ($i = 0; $i < $count; $i++) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK || empty($files['name'][$i])) {
                continue;
            }
            
            $file_entry = array(
                'name'     => sanitize_file_name($files['name'][$i]),
                'type'     => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error'    => $files['error'][$i],
                'size'     => $files['size'][$i],
            );
            
            $upload_overrides = array(
                'test_form' => false,
                'mimes'     => array(
                    'jpg|jpeg|jpe' => 'image/jpeg',
                    'gif'          => 'image/gif',
                    'png'          => 'image/png',
                    'webp'         => 'image/webp',
                    'pdf'          => 'application/pdf',
                    'doc'          => 'application/msword',
                    'docx'         => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'zip'          => 'application/zip',
                    'mp3|m4a|ogg|wav' => 'audio/mpeg',
                ),
            );
            
            $movefile = wp_handle_upload($file_entry, $upload_overrides);
            if ($movefile && empty($movefile['error']) && !empty($movefile['url'])) {
                $attachments[] = esc_url_raw($movefile['url']);
            }
        }
    }
    
    if (empty($message) && empty($attachments)) {
        wp_send_json_error(array('message' => 'Message or attachment cannot be empty'));
        return;
    }
    
    // Get current user info
    $sender = get_userdata($current_user_id);
    $sender_name = $sender ? $sender->display_name : 'User';
    $sender_avatar = get_avatar_url($current_user_id, array('size' => 150));
    $custom_avatar = get_user_meta($current_user_id, 'custom_avatar', true);
    if ($custom_avatar) {
        $sender_avatar = $custom_avatar;
    }
    
    // Create message ID
    $message_id = 'msg_' . wp_generate_uuid4();
    
    // Create message object
    $chat_message = array(
        'id' => $message_id,
        'sender_id' => $current_user_id,
        'recipient_id' => $recipient_id,
        'message' => $message,
        'attachments' => $attachments,
        'reactions' => array(),
        'unsent' => false,
        'time' => current_time('mysql'),
        'read' => false,
        'sender_name' => $sender_name,
        'sender_avatar' => $sender_avatar
    );
    
    // Save to transient (last 100 messages per conversation)
    $conversation_key = min($current_user_id, $recipient_id) . '_' . max($current_user_id, $recipient_id);
    $conversations = get_transient('nymia_chat_messages');
    if (!is_array($conversations)) {
        $conversations = array();
    }
    
    if (!isset($conversations[$conversation_key])) {
        $conversations[$conversation_key] = array();
    }
    
    $conversations[$conversation_key][] = $chat_message;
    
    // Keep only last 100 messages
    if (count($conversations[$conversation_key]) > 100) {
        $conversations[$conversation_key] = array_slice($conversations[$conversation_key], -100);
    }
    
    set_transient('nymia_chat_messages', $conversations, 30 * DAY_IN_SECONDS);
    
    // Send notification to recipient
    if (function_exists('nymia_create_notification')) {
        $current_user_obj = get_userdata($current_user_id);
        $current_username = $current_user_obj ? $current_user_obj->user_login : '';
        $profile_url = !empty($current_username) ? home_url('/profile/?username=' . urlencode($current_username)) : home_url('/profile/');
        nymia_create_notification($recipient_id, 'message', $sender_name . ' sent you a message', $profile_url, $current_user_id);
    }
    
    wp_send_json_success(array('message' => $chat_message));
}
add_action('wp_ajax_nymia_send_chat_message', 'nymia_send_chat_message');

/**
 * REACT TO CHAT MESSAGE (AJAX)
 * Adds/toggles emoji reaction to a chat message
 */
function nymia_react_to_chat_message() {
    check_ajax_referer('nymia_chat_action', 'nonce');
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Not logged in'));
        return;
    }
    $current_user_id = get_current_user_id();
    $message_id = isset($_POST['message_id']) ? sanitize_text_field(wp_unslash($_POST['message_id'])) : '';
    $other_user_id = isset($_POST['other_user_id']) ? intval($_POST['other_user_id']) : 0;
    $emoji = isset($_POST['emoji']) ? wp_unslash($_POST['emoji']) : '';
    $emoji = trim(strip_tags($emoji));
    
    if (!$message_id || !$other_user_id || empty($emoji)) {
        wp_send_json_error(array('message' => 'Invalid parameters'));
        return;
    }
    
    $conversation_key = min($current_user_id, $other_user_id) . '_' . max($current_user_id, $other_user_id);
    $conversations = get_transient('nymia_chat_messages');
    if (!is_array($conversations) || !isset($conversations[$conversation_key])) {
        wp_send_json_error(array('message' => 'Conversation not found'));
        return;
    }
    
    $updated = false;
    $updated_reactions = array();
    foreach ($conversations[$conversation_key] as $idx => $msg) {
        if ((string)$msg['id'] === (string)$message_id) {
            $reactions = isset($msg['reactions']) && is_array($msg['reactions']) ? $msg['reactions'] : array();
            if (!isset($reactions[$emoji]) || !is_array($reactions[$emoji])) {
                $reactions[$emoji] = array();
            }
            $user_key = array_search($current_user_id, $reactions[$emoji]);
            if ($user_key !== false) {
                // User already reacted -> toggle off
                unset($reactions[$emoji][$user_key]);
                $reactions[$emoji] = array_values($reactions[$emoji]);
                if (empty($reactions[$emoji])) {
                    unset($reactions[$emoji]);
                }
            } else {
                // Add reaction
                $reactions[$emoji][] = $current_user_id;
            }
            $conversations[$conversation_key][$idx]['reactions'] = $reactions;
            $updated_reactions = $reactions;
            $updated = true;
            break;
        }
    }
    
    if ($updated) {
        set_transient('nymia_chat_messages', $conversations, 30 * DAY_IN_SECONDS);
        wp_send_json_success(array('message' => 'Reaction updated', 'reactions' => $updated_reactions));
    } else {
        wp_send_json_error(array('message' => 'Message not found'));
    }
}
add_action('wp_ajax_nymia_react_to_chat_message', 'nymia_react_to_chat_message');

/**
 * EDIT CHAT MESSAGE (AJAX)
 * Sender edits message content
 */
function nymia_edit_chat_message() {
    check_ajax_referer('nymia_chat_action', 'nonce');
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Not logged in'));
        return;
    }
    $current_user_id = get_current_user_id();
    $message_id = isset($_POST['message_id']) ? sanitize_text_field(wp_unslash($_POST['message_id'])) : '';
    $other_user_id = isset($_POST['other_user_id']) ? intval($_POST['other_user_id']) : 0;
    $new_message = isset($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';
    
    if (!$message_id || !$other_user_id || $new_message === '') {
        wp_send_json_error(array('message' => 'Invalid parameters or empty message'));
        return;
    }
    
    $conversation_key = min($current_user_id, $other_user_id) . '_' . max($current_user_id, $other_user_id);
    $conversations = get_transient('nymia_chat_messages');
    if (!is_array($conversations) || !isset($conversations[$conversation_key])) {
        wp_send_json_error(array('message' => 'Conversation not found'));
        return;
    }
    
    $updated = false;
    foreach ($conversations[$conversation_key] as $idx => $msg) {
        if ((string)$msg['id'] === (string)$message_id) {
            if ((int)$msg['sender_id'] !== $current_user_id && !current_user_can('manage_options')) {
                wp_send_json_error(array('message' => 'You can only edit your own messages'));
                return;
            }
            if (!empty($msg['unsent'])) {
                wp_send_json_error(array('message' => 'Cannot edit an unsent message'));
                return;
            }
            $conversations[$conversation_key][$idx]['message'] = $new_message;
            $conversations[$conversation_key][$idx]['edited'] = true;
            $conversations[$conversation_key][$idx]['edited_time'] = current_time('mysql');
            $updated = true;
            break;
        }
    }
    
    if ($updated) {
        set_transient('nymia_chat_messages', $conversations, 30 * DAY_IN_SECONDS);
        wp_send_json_success(array('message' => 'Message edited successfully'));
    } else {
        wp_send_json_error(array('message' => 'Message not found'));
    }
}
add_action('wp_ajax_nymia_edit_chat_message', 'nymia_edit_chat_message');

/**
 * DELETE CHAT MESSAGE (AJAX)
 * Permanently removes a message from conversation
 */
function nymia_delete_chat_message() {
    check_ajax_referer('nymia_chat_action', 'nonce');
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Not logged in'));
        return;
    }
    $current_user_id = get_current_user_id();
    $message_id = isset($_POST['message_id']) ? sanitize_text_field(wp_unslash($_POST['message_id'])) : '';
    $other_user_id = isset($_POST['other_user_id']) ? intval($_POST['other_user_id']) : 0;
    
    if (!$message_id || !$other_user_id) {
        wp_send_json_error(array('message' => 'Invalid parameters'));
        return;
    }
    
    $conversation_key = min($current_user_id, $other_user_id) . '_' . max($current_user_id, $other_user_id);
    $conversations = get_transient('nymia_chat_messages');
    if (!is_array($conversations) || !isset($conversations[$conversation_key])) {
        wp_send_json_error(array('message' => 'Conversation not found'));
        return;
    }
    
    $deleted = false;
    foreach ($conversations[$conversation_key] as $idx => $msg) {
        if ((string)$msg['id'] === (string)$message_id) {
            if ((int)$msg['sender_id'] !== $current_user_id && !current_user_can('manage_options')) {
                wp_send_json_error(array('message' => 'You can only delete your own messages'));
                return;
            }
            unset($conversations[$conversation_key][$idx]);
            $conversations[$conversation_key] = array_values($conversations[$conversation_key]);
            $deleted = true;
            break;
        }
    }
    
    if ($deleted) {
        set_transient('nymia_chat_messages', $conversations, 30 * DAY_IN_SECONDS);
        wp_send_json_success(array('message' => 'Message deleted successfully'));
    } else {
        wp_send_json_error(array('message' => 'Message not found'));
    }
}
add_action('wp_ajax_nymia_delete_chat_message', 'nymia_delete_chat_message');

/**
 * UNSEND CHAT MESSAGE (AJAX)
 * Sender unsends message for everyone
 */
function nymia_unsend_chat_message() {
    check_ajax_referer('nymia_chat_action', 'nonce');
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Not logged in'));
        return;
    }
    $current_user_id = get_current_user_id();
    $message_id = isset($_POST['message_id']) ? sanitize_text_field(wp_unslash($_POST['message_id'])) : '';
    $other_user_id = isset($_POST['other_user_id']) ? intval($_POST['other_user_id']) : 0;
    
    if (!$message_id || !$other_user_id) {
        wp_send_json_error(array('message' => 'Invalid parameters'));
        return;
    }
    
    $conversation_key = min($current_user_id, $other_user_id) . '_' . max($current_user_id, $other_user_id);
    $conversations = get_transient('nymia_chat_messages');
    if (!is_array($conversations) || !isset($conversations[$conversation_key])) {
        wp_send_json_error(array('message' => 'Conversation not found'));
        return;
    }
    
    $removed = false;
    foreach ($conversations[$conversation_key] as $idx => $msg) {
        if ((string)$msg['id'] === (string)$message_id) {
            // Only sender can unsend
            if ((int)$msg['sender_id'] !== $current_user_id && !current_user_can('manage_options')) {
                wp_send_json_error(array('message' => 'You can only unsend your own messages'));
                return;
            }
            $conversations[$conversation_key][$idx]['unsent'] = true;
            $conversations[$conversation_key][$idx]['message'] = 'This message was unsent';
            $conversations[$conversation_key][$idx]['attachments'] = array();
            $conversations[$conversation_key][$idx]['reactions'] = array();
            $removed = true;
            break;
        }
    }
    
    if ($removed) {
        set_transient('nymia_chat_messages', $conversations, 30 * DAY_IN_SECONDS);
        wp_send_json_success(array('message' => 'Message unsent successfully'));
    } else {
        wp_send_json_error(array('message' => 'Message not found'));
    }
}
add_action('wp_ajax_nymia_unsend_chat_message', 'nymia_unsend_chat_message');

/**
 * GET CHAT MESSAGES (AJAX)
 * Retrieves chat messages for a conversation
 */
function nymia_get_chat_messages() {
    check_ajax_referer('nymia_chat_action', 'nonce');
    
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'You must be logged in'));
        return;
    }
    
    $current_user_id = get_current_user_id();
    $other_user_id = isset($_POST['other_user_id']) ? intval($_POST['other_user_id']) : 0;
    
    if (!$other_user_id) {
        wp_send_json_error(array('message' => 'Invalid user'));
        return;
    }
    
    $conversation_key = min($current_user_id, $other_user_id) . '_' . max($current_user_id, $other_user_id);
    $conversations = get_transient('nymia_chat_messages');
    
    if (!is_array($conversations) || !isset($conversations[$conversation_key])) {
        wp_send_json_success(array('messages' => array()));
        return;
    }
    
    // Mark messages as read
    foreach ($conversations[$conversation_key] as $key => $msg) {
        if ($msg['recipient_id'] == $current_user_id) {
            $conversations[$conversation_key][$key]['read'] = true;
        }
    }
    
    set_transient('nymia_chat_messages', $conversations, 30 * DAY_IN_SECONDS);
    
    wp_send_json_success(array('messages' => $conversations[$conversation_key]));
}
add_action('wp_ajax_nymia_get_chat_messages', 'nymia_get_chat_messages');

/**
 * Relay short-lived WebRTC signaling messages for a chat call.
 */
function nymia_chat_call_signal() {
    check_ajax_referer('nymia_chat_action', 'nonce');

    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'You must be logged in'));
        return;
    }

    $sender_id = get_current_user_id();
    $recipient_id = isset($_POST['recipient_id']) ? intval($_POST['recipient_id']) : 0;
    $type = isset($_POST['signal_type']) ? sanitize_key($_POST['signal_type']) : '';
    $signal = isset($_POST['signal']) ? wp_unslash($_POST['signal']) : '';

    if (!$recipient_id || $recipient_id === $sender_id || !get_userdata($recipient_id)) {
        wp_send_json_error(array('message' => 'Invalid call recipient'));
        return;
    }

    if (!current_user_can('manage_options') && !nymia_is_following($sender_id, $recipient_id) && !nymia_is_following($recipient_id, $sender_id)) {
        wp_send_json_error(array('message' => 'You can only call users you follow or who follow you'));
        return;
    }

    $allowed_types = array('offer', 'answer', 'ice', 'hangup', 'reject', 'cancel');
    if (!in_array($type, $allowed_types, true) || strlen($signal) > 65536) {
        wp_send_json_error(array('message' => 'Invalid call signal'));
        return;
    }

    $payload = array();
    if ($signal !== '') {
        $payload = json_decode($signal, true);
        if (!is_array($payload)) {
            wp_send_json_error(array('message' => 'Invalid call signal payload'));
            return;
        }
    }

    $conversation_key = min($sender_id, $recipient_id) . '_' . max($sender_id, $recipient_id);
    $signals = get_transient('nymia_chat_call_signals');
    $signals = is_array($signals) ? $signals : array();
    $now = time();

    // Purge stale signals older than 60 seconds
    foreach ($signals as $key => $items) {
        $signals[$key] = array_values(array_filter((array) $items, function ($item) use ($now) {
            return isset($item['time']) && ($now - (int) $item['time']) < 60;
        }));
        if (!$signals[$key]) {
            unset($signals[$key]);
        }
    }

    if (!isset($signals[$conversation_key])) {
        $signals[$conversation_key] = array();
    }

    // Starting a new offer or ending call clears previous signals for this conversation pair
    if (in_array($type, array('offer', 'hangup', 'reject', 'cancel'), true)) {
        $signals[$conversation_key] = array();
    }

    $signals[$conversation_key][] = array(
        'id' => wp_generate_uuid4(),
        'sender_id' => $sender_id,
        'recipient_id' => $recipient_id,
        'sender_name' => get_the_author_meta('display_name', $sender_id),
        'sender_avatar' => get_avatar_url($sender_id, array('size' => 150)),
        'type' => $type,
        'signal' => $payload,
        'time' => $now,
    );
    $signals[$conversation_key] = array_slice($signals[$conversation_key], -100);
    set_transient('nymia_chat_call_signals', $signals, 5 * MINUTE_IN_SECONDS);

    wp_send_json_success();
}
add_action('wp_ajax_nymia_chat_call_signal', 'nymia_chat_call_signal');

/**
 * Poll for WebRTC signaling messages addressed to the current chat user.
 */
function nymia_poll_chat_call_signals() {
    check_ajax_referer('nymia_chat_action', 'nonce');

    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'You must be logged in'));
        return;
    }

    $current_user_id = get_current_user_id();
    $other_user_id = isset($_POST['other_user_id']) ? intval($_POST['other_user_id']) : 0;
    $signals = get_transient('nymia_chat_call_signals');
    $events = array();
    if (is_array($signals)) {
        foreach ($signals as $conversation_key => $conversation_events) {
            if ($other_user_id) {
                $expected_key = min($current_user_id, $other_user_id) . '_' . max($current_user_id, $other_user_id);
                if ($conversation_key !== $expected_key) {
                    continue;
                }
            }
            foreach ((array) $conversation_events as $event) {
                if ((int) ($event['recipient_id'] ?? 0) === $current_user_id) {
                    $events[] = $event;
                }
            }
        }
    }

    wp_send_json_success(array('signals' => $events));
}
add_action('wp_ajax_nymia_poll_chat_call_signals', 'nymia_poll_chat_call_signals');

/**
 * Determine if a user is currently online (active within threshold seconds).
 *
 * @param int $user_id
 * @param int $threshold
 * @return bool
 */
function nymia_is_user_online($user_id, $threshold = 120) {
    $user_id = intval($user_id);
    if (!$user_id) {
        return false;
    }

    $last_active = (int) get_user_meta($user_id, 'nymia_chat_last_active', true);
    if (!$last_active) {
        return false;
    }

    return (current_time('timestamp') - $last_active) <= $threshold;
}

/**
 * Record the current user's chat activity timestamp.
 */
function nymia_chat_ping() {
    check_ajax_referer('nymia_chat_action', 'nonce');

    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'You must be logged in'));
        return;
    }

    update_user_meta(get_current_user_id(), 'nymia_chat_last_active', current_time('timestamp'));
    wp_send_json_success();
}
add_action('wp_ajax_nymia_chat_ping', 'nymia_chat_ping');

/**
 * Retrieve a user's chat status (online/offline).
 */
function nymia_get_user_status() {
    check_ajax_referer('nymia_chat_action', 'nonce');

    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'You must be logged in'));
        return;
    }

    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    if (!$user_id) {
        wp_send_json_error(array('message' => 'Invalid user'));
        return;
    }

    $last_active = (int) get_user_meta($user_id, 'nymia_chat_last_active', true);
    $is_online = nymia_is_user_online($user_id);
    $last_active_human = $last_active ? human_time_diff($last_active, current_time('timestamp')) : '';

    wp_send_json_success(array(
        'is_online' => $is_online,
        'last_active' => $last_active,
        'last_active_human' => $last_active_human,
    ));
}
add_action('wp_ajax_nymia_get_user_status', 'nymia_get_user_status');

/**
 * GET CHAT CONVERSATIONS (AJAX)
 * Retrieves list of conversations for current user
 */
function nymia_get_chat_conversations() {
    check_ajax_referer('nymia_chat_action', 'nonce');
    
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'You must be logged in'));
        return;
    }
    
    $current_user_id = get_current_user_id();
    $conversations = get_transient('nymia_chat_messages');
    $user_conversations = array();
    $now = current_time('timestamp');
    
    if (is_array($conversations)) {
        foreach ($conversations as $key => $messages) {
            if (!empty($messages)) {
                $last_message = end($messages);
                
                // Check if current user is part of this conversation
                if ($last_message['sender_id'] == $current_user_id || $last_message['recipient_id'] == $current_user_id) {
                    $other_user_id = ($last_message['sender_id'] == $current_user_id) ? $last_message['recipient_id'] : $last_message['sender_id'];
                    $other_user = get_userdata($other_user_id);
                    
                    if ($other_user) {
                        $user_avatar = get_avatar_url($other_user_id, array('size' => 150));
                        $custom_avatar = get_user_meta($other_user_id, 'custom_avatar', true);
                        if ($custom_avatar) {
                            $user_avatar = $custom_avatar;
                        }
                        
                        // Count unread messages
                        $last_active = (int) get_user_meta($other_user_id, 'nymia_chat_last_active', true);
                        $unread_count = 0;
                        foreach ($messages as $msg) {
                            if ($msg['recipient_id'] == $current_user_id && !$msg['read']) {
                                $unread_count++;
                            }
                        }
                        
                        $user_conversations[] = array(
                            'user_id' => $other_user_id,
                            'user_name' => $other_user->display_name,
                            'user_avatar' => $user_avatar,
                            'last_message' => $last_message['message'],
                            'last_message_time' => $last_message['time'],
                            'unread_count' => $unread_count,
                            'is_online' => nymia_is_user_online($other_user_id),
                            'last_active' => $last_active,
                            'last_active_human' => $last_active ? human_time_diff($last_active, $now) : '',
                        );
                    }
                }
            }
        }
        
        // Sort by last message time
        usort($user_conversations, function($a, $b) {
            return strtotime($b['last_message_time']) - strtotime($a['last_message_time']);
        });
    }
    
    wp_send_json_success(array('conversations' => $user_conversations));
}
add_action('wp_ajax_nymia_get_chat_conversations', 'nymia_get_chat_conversations');

/**
 * SEARCH CHAT USERS (AJAX)
 * Allows searching platform creators and users to start a new conversation
 */
function nymia_search_chat_users() {
    check_ajax_referer('nymia_chat_action', 'nonce');
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'You must be logged in'));
        return;
    }
    
    $current_user_id = get_current_user_id();
    $term = isset($_POST['term']) ? sanitize_text_field($_POST['term']) : '';
    
    $args = array(
        'exclude' => array($current_user_id),
        'number'  => 20,
    );
    if (!empty($term)) {
        $args['search'] = '*' . esc_attr($term) . '*';
        $args['search_columns'] = array('user_login', 'user_nicename', 'display_name');
    }
    
    $users = get_users($args);
    $results = array();
    
    foreach ($users as $u) {
        $avatar = get_avatar_url($u->ID, array('size' => 150));
        $custom_avatar = get_user_meta($u->ID, 'custom_avatar', true);
        if ($custom_avatar) {
            $avatar = $custom_avatar;
        }
        $results[] = array(
            'user_id'     => $u->ID,
            'user_name'   => $u->display_name,
            'user_avatar' => $avatar,
            'is_online'   => nymia_is_user_online($u->ID),
        );
    }
    
    wp_send_json_success(array('users' => $results));
}
add_action('wp_ajax_nymia_search_chat_users', 'nymia_search_chat_users');

/**
 * Process creator request helper.
 *
 * @param int   $user_id
 * @param array $kyc_data
 * @return true|WP_Error
 */
function nymia_process_creator_request($user_id, $kyc_data = array()) {
    $user_id = intval($user_id);
    if (!$user_id) {
        return new WP_Error('invalid_user', __('Invalid user.', 'nymia'));
    }

    $user = get_userdata($user_id);
    if (!$user) {
        return new WP_Error('missing_user', __('User not found.', 'nymia'));
    }

    if (user_can($user_id, 'edit_posts')) {
        return new WP_Error('already_creator', __('You are already a creator!', 'nymia'));
    }

    $existing_request = get_user_meta($user_id, 'nymia_creator_request_pending', true);
    if ($existing_request === 'yes') {
        return new WP_Error('already_pending', __('You already have a pending creator request.', 'nymia'));
    }

    if (!empty($kyc_data)) {
        update_user_meta($user_id, 'nymia_creator_kyc_data', $kyc_data);
        update_user_meta($user_id, 'nymia_creator_kyc_status', 'submitted');
        if (!empty($kyc_data['photo_capture'])) {
            update_user_meta($user_id, 'nymia_creator_kyc_photo', esc_url_raw($kyc_data['photo_capture']));
        }
    }

    update_user_meta($user_id, 'nymia_creator_request_pending', 'yes');
    update_user_meta($user_id, 'nymia_creator_request_date', current_time('mysql'));

    $pending_requests = get_option('nymia_creator_pending_requests', array());
    $kyc_document = !empty($kyc_data['document']) ? $kyc_data['document'] : '';
    $kyc_photo    = !empty($kyc_data['photo_capture']) ? $kyc_data['photo_capture'] : '';
    $pending_requests[$user_id] = array(
        'user_id'      => $user_id,
        'name'         => $user->display_name ?: $user->user_login,
        'submitted_at' => current_time('mysql'),
        'kyc_status'   => 'submitted',
        'kyc_photo'    => $kyc_photo,
        'kyc_document' => $kyc_document,
        'kyc_full_name' => !empty($kyc_data['full_name']) ? $kyc_data['full_name'] : '',
        'kyc_dob'       => !empty($kyc_data['dob']) ? $kyc_data['dob'] : '',
        'kyc_phone'     => !empty($kyc_data['phone']) ? $kyc_data['phone'] : '',
        'kyc_id_type'  => !empty($kyc_data['id_type']) ? $kyc_data['id_type'] : '',
        'kyc_id_number'=> !empty($kyc_data['id_number']) ? $kyc_data['id_number'] : '',
        'kyc_address'  => !empty($kyc_data['address']) ? $kyc_data['address'] : '',
    );
    update_option('nymia_creator_pending_requests', $pending_requests);

    $admins = get_users(array('role' => 'administrator'));
    foreach ($admins as $admin) {
        if (function_exists('nymia_create_notification')) {
            $profile_url = home_url('/profile/?user_id=' . $user_id);
            nymia_create_notification(
                $admin->ID,
                'creator_request',
                sprintf(__('%s submitted a creator application.', 'nymia'), $user->display_name ?: $user->user_login),
                $profile_url,
                $user_id
            );
        }
    }

    return true;
}

/**
 * Submit creator KYC (AJAX)
 */
function nymia_submit_creator_kyc() {
    check_ajax_referer('nymia_creator_kyc', 'nonce');
    
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('You must be logged in to submit verification.', 'nymia')));
        return;
    }
    
    $current_user_id = get_current_user_id();

    $full_name = isset($_POST['kyc_full_name']) ? sanitize_text_field(wp_unslash($_POST['kyc_full_name'])) : '';
    $dob       = isset($_POST['kyc_dob']) ? sanitize_text_field(wp_unslash($_POST['kyc_dob'])) : '';
    $phone     = isset($_POST['kyc_phone']) ? sanitize_text_field(wp_unslash($_POST['kyc_phone'])) : '';
    $id_type   = isset($_POST['kyc_id_type']) ? sanitize_text_field(wp_unslash($_POST['kyc_id_type'])) : '';
    $id_number = isset($_POST['kyc_id_number']) ? sanitize_text_field(wp_unslash($_POST['kyc_id_number'])) : '';
    $address   = isset($_POST['kyc_address']) ? sanitize_textarea_field(wp_unslash($_POST['kyc_address'])) : '';

    if (empty($full_name) || empty($dob) || empty($phone) || empty($id_type) || empty($id_number)) {
        wp_send_json_error(array('message' => __('Please complete all required KYC fields.', 'nymia')));
        return;
    }
    
    $kyc_document_url = '';
    if (!empty($_FILES['kyc_document']['name'])) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $upload = wp_handle_upload($_FILES['kyc_document'], array('test_form' => false));
        if (isset($upload['error'])) {
            wp_send_json_error(array('message' => sprintf(__('Document upload failed: %s', 'nymia'), $upload['error'])));
        return;
    }
        $kyc_document_url = esc_url_raw($upload['url']);
    }

    $photo_capture_url = '';
    if (!empty($_FILES['kyc_photo_capture']['name'])) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $photo_upload = wp_handle_upload($_FILES['kyc_photo_capture'], array('test_form' => false));
        if (isset($photo_upload['error'])) {
            wp_send_json_error(array('message' => sprintf(__('Photo capture upload failed: %s', 'nymia'), $photo_upload['error'])));
            return;
        }
        $photo_capture_url = esc_url_raw($photo_upload['url']);
    }

    if (empty($kyc_document_url) && empty($photo_capture_url)) {
        wp_send_json_error(array('message' => __('Please upload a document or capture a photo for verification.', 'nymia')));
        return;
    }

    $kyc_data = array(
        'full_name'  => $full_name,
        'dob'        => $dob,
        'phone'      => $phone,
        'id_type'    => $id_type,
        'id_number'  => $id_number,
        'address'    => $address,
        'document'   => $kyc_document_url,
        'photo_capture' => $photo_capture_url,
        'submitted'  => current_time('mysql'),
    );

    $result = nymia_process_creator_request($current_user_id, $kyc_data);
    if (is_wp_error($result)) {
        wp_send_json_error(array('message' => $result->get_error_message()));
        return;
    }
    
    wp_send_json_success(array(
        'message' => __('Thank you! Your KYC has been submitted. Our team will review your creator application shortly.', 'nymia')
    ));
}
add_action('wp_ajax_nymia_submit_creator_kyc', 'nymia_submit_creator_kyc');

/**
 * Admin review of creator KYC requests (AJAX).
 */
function nymia_admin_review_kyc() {
    check_ajax_referer('nymia_admin_review_kyc', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'nymia')));
        return;
    }

    $user_id  = isset($_POST['userId']) ? absint($_POST['userId']) : 0;
    $decision = isset($_POST['decision']) ? sanitize_text_field(wp_unslash($_POST['decision'])) : '';
    $valid_decisions = array('approve', 'reject');

    if (!$user_id || !in_array($decision, $valid_decisions, true)) {
        wp_send_json_error(array('message' => __('Invalid request parameters.', 'nymia')));
        return;
    }

    $pending_requests = get_option('nymia_creator_pending_requests', array());
    if (!isset($pending_requests[$user_id])) {
        wp_send_json_error(array('message' => __('This request has already been processed.', 'nymia')));
        return;
    }

    $user = get_userdata($user_id);
    if (!$user) {
        unset($pending_requests[$user_id]);
        update_option('nymia_creator_pending_requests', $pending_requests);
        wp_send_json_error(array('message' => __('User no longer exists.', 'nymia')));
        return;
    }

    $status_label = '';

    if ($decision === 'approve') {
        if (!user_can($user_id, 'edit_posts')) {
            $user->set_role('author');
        }
        update_user_meta($user_id, 'nymia_creator_request_pending', 'approved');
        update_user_meta($user_id, 'nymia_creator_kyc_status', 'approved');
        update_user_meta($user_id, 'nymia_creator_request_approved_at', current_time('mysql'));
        $status_label = __('Approved', 'nymia');
    } else {
        update_user_meta($user_id, 'nymia_creator_request_pending', 'rejected');
        update_user_meta($user_id, 'nymia_creator_kyc_status', 'rejected');
        update_user_meta($user_id, 'nymia_creator_request_rejected_at', current_time('mysql'));
        $status_label = __('Rejected', 'nymia');
    }

    unset($pending_requests[$user_id]);
    update_option('nymia_creator_pending_requests', $pending_requests);

    wp_send_json_success(array(
        'message'       => __('KYC decision recorded.', 'nymia'),
        'status'        => $decision,
        'statusLabel'   => $status_label,
        'pendingCount'  => count($pending_requests),
    ));
}
add_action('wp_ajax_nymia_admin_review_kyc', 'nymia_admin_review_kyc');

/**
 * Update a user's account status (active, suspended, banned) via AJAX.
 */
function nymia_admin_update_user_status() {
    check_ajax_referer('nymia_admin_user_actions', 'nonce');

    if (!current_user_can('promote_users')) {
        wp_send_json_error(array('message' => __('You do not have permission to modify users.', 'nymia')));
    }

    $user_id = isset($_POST['userId']) ? intval($_POST['userId']) : 0;
    $status  = isset($_POST['status']) ? sanitize_key($_POST['status']) : '';
    $note    = isset($_POST['note']) ? sanitize_textarea_field(wp_unslash($_POST['note'])) : '';

    $allowed_statuses = array('active', 'suspended', 'banned');

    if (!$user_id || !in_array($status, $allowed_statuses, true)) {
        wp_send_json_error(array('message' => __('Invalid user or status.', 'nymia')));
    }

    if ($user_id === get_current_user_id()) {
        wp_send_json_error(array('message' => __('You cannot change your own status.', 'nymia')));
    }

    $user = get_userdata($user_id);
    if (!$user) {
        wp_send_json_error(array('message' => __('User not found.', 'nymia')));
    }

    if (user_can($user_id, 'manage_options')) {
        wp_send_json_error(array('message' => __('You cannot modify another administrator.', 'nymia')));
    }

    $expires_ts = null;
    if ($status === 'suspended') {
        $duration_value = isset($_POST['durationValue']) ? intval($_POST['durationValue']) : 0;
        $duration_unit  = isset($_POST['durationUnit']) ? sanitize_key($_POST['durationUnit']) : '';

        if ($duration_value > 0) {
            $interval_spec = '';
            switch ($duration_unit) {
                case 'weeks':
                    $interval_spec = 'P' . $duration_value . 'W';
                    break;
                case 'months':
                    $interval_spec = 'P' . $duration_value . 'M';
                    break;
                case 'years':
                    $interval_spec = 'P' . $duration_value . 'Y';
                    break;
                case 'days':
                default:
                    $interval_spec = 'P' . $duration_value . 'D';
                    break;
            }

            try {
                $timezone = wp_timezone();
                $date = new DateTime('now', $timezone);
                $date->add(new DateInterval($interval_spec));
                $expires_ts = $date->getTimestamp();
            } catch (Exception $e) {
                $expires_ts = null;
            }
        }
    }

    nymia_set_user_account_status($user_id, $status, $expires_ts);
    update_user_meta($user_id, 'nymia_last_status_note', $note);
    update_user_meta($user_id, 'nymia_last_status_changed_by', get_current_user_id());
    update_user_meta($user_id, 'nymia_last_status_changed_at', current_time('mysql'));

    nymia_send_account_status_email($user, $status, $note, $expires_ts);

    wp_send_json_success(array(
        'status'      => $status,
        'statusLabel' => nymia_get_user_account_status_label($status),
        'expiresAt'   => $expires_ts ? wp_date(get_option('date_format') . ' ' . get_option('time_format'), $expires_ts) : '',
        'expiresTimestamp' => $expires_ts ? (int) $expires_ts : 0,
    ));
}
add_action('wp_ajax_nymia_admin_update_user_status', 'nymia_admin_update_user_status');

/**
 * Delete a user account through the dashboard table.
 */
function nymia_admin_delete_user_account() {
    check_ajax_referer('nymia_admin_user_actions', 'nonce');

    if (!current_user_can('delete_users')) {
        wp_send_json_error(array('message' => __('You do not have permission to delete users.', 'nymia')));
    }

    $user_id = isset($_POST['userId']) ? intval($_POST['userId']) : 0;
    $note    = isset($_POST['note']) ? sanitize_textarea_field(wp_unslash($_POST['note'])) : '';
    if (!$user_id) {
        wp_send_json_error(array('message' => __('Invalid user.', 'nymia')));
    }

    if ($user_id === get_current_user_id()) {
        wp_send_json_error(array('message' => __('You cannot delete your own account.', 'nymia')));
    }

    if (user_can($user_id, 'manage_options')) {
        wp_send_json_error(array('message' => __('You cannot delete another administrator.', 'nymia')));
    }

    $user = get_userdata($user_id);
    if (!$user) {
        wp_send_json_error(array('message' => __('User not found.', 'nymia')));
    }

    nymia_send_account_status_email($user, 'deleted', $note, null);

    if (!function_exists('wp_delete_user')) {
        require_once ABSPATH . 'wp-admin/includes/user.php';
    }

    $deleted = wp_delete_user($user_id);
    if (!$deleted) {
        wp_send_json_error(array('message' => __('Unable to delete user.', 'nymia')));
    }

    wp_send_json_success(array('deleted' => true));
}
add_action('wp_ajax_nymia_admin_delete_user', 'nymia_admin_delete_user_account');

/**
 * Delete a product (audio or ebook) from the dashboard (AJAX).
 */
function nymia_admin_delete_product() {
    check_ajax_referer('nymia_admin_delete_product', 'nonce');

    if (!current_user_can('delete_posts') && !current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('You do not have permission to delete products.', 'nymia')));
    }

    $product_type  = isset($_POST['productType']) ? sanitize_key(wp_unslash($_POST['productType'])) : '';
    $product_id    = isset($_POST['productId']) ? (int) $_POST['productId'] : 0;
    $product_user  = isset($_POST['productUser']) ? (int) $_POST['productUser'] : 0;
    $product_title = isset($_POST['productTitle']) ? sanitize_text_field(wp_unslash($_POST['productTitle'])) : '';
    $note          = isset($_POST['productNote']) ? wp_strip_all_tags(wp_unslash($_POST['productNote'])) : '';

    if (!$product_type || !$product_id) {
        wp_send_json_error(array('message' => __('Invalid product reference.', 'nymia')));
    }

    $deleted = false;
    $removed_item = null;
    $token = '';

    if ($product_type === 'audio') {
        $all_audio = get_transient('nymia_all_audio');
        if (is_array($all_audio)) {
            $filtered_audio = array();
            foreach ($all_audio as $audio_item) {
                $item_id = isset($audio_item['id']) ? (int) $audio_item['id'] : 0;
                if ($item_id === $product_id) {
                    if (!$removed_item) {
                        $removed_item = $audio_item;
                    }
                    $deleted = true;
                    continue;
                }
                $filtered_audio[] = $audio_item;
            }
            set_transient('nymia_all_audio', $filtered_audio, 30 * DAY_IN_SECONDS);
        }

        if ($product_user) {
            $user_audio = get_transient('nymia_user_audio_' . $product_user);
            if (is_array($user_audio)) {
                $filtered_user_audio = array();
                foreach ($user_audio as $audio_item) {
                    $item_id = isset($audio_item['id']) ? (int) $audio_item['id'] : 0;
                    if ($item_id === $product_id) {
                        if (!$removed_item) {
                            $removed_item = $audio_item;
                        }
                        $deleted = true;
                        continue;
                    }
                    $filtered_user_audio[] = $audio_item;
                }
                set_transient('nymia_user_audio_' . $product_user, $filtered_user_audio, 30 * DAY_IN_SECONDS);
            }
        }
    } elseif ($product_type === 'ebook') {
        $all_ebooks = get_transient('nymia_all_ebooks');
        if (is_array($all_ebooks)) {
            $filtered_ebooks = array();
            foreach ($all_ebooks as $ebook_item) {
                $item_id = isset($ebook_item['id']) ? (int) $ebook_item['id'] : 0;
                if ($item_id === $product_id) {
                    if (!$removed_item) {
                        $removed_item = $ebook_item;
                    }
                    $deleted = true;
                    continue;
                }
                $filtered_ebooks[] = $ebook_item;
            }
            set_transient('nymia_all_ebooks', $filtered_ebooks, 30 * DAY_IN_SECONDS);
        }

        if ($product_user) {
            $user_ebooks = get_transient('nymia_user_ebook_' . $product_user);
            if (is_array($user_ebooks)) {
                $filtered_user_ebooks = array();
                foreach ($user_ebooks as $ebook_item) {
                    $item_id = isset($ebook_item['id']) ? (int) $ebook_item['id'] : 0;
                    if ($item_id === $product_id) {
                        if (!$removed_item) {
                            $removed_item = $ebook_item;
                        }
                        $deleted = true;
                        continue;
                    }
                    $filtered_user_ebooks[] = $ebook_item;
                }
                set_transient('nymia_user_ebook_' . $product_user, $filtered_user_ebooks, 30 * DAY_IN_SECONDS);
            }
        }
    } else {
        wp_send_json_error(array('message' => __('Unsupported product type.', 'nymia')));
    }

    if (!$deleted) {
        wp_send_json_error(array('message' => __('Product could not be located.', 'nymia')));
    }

    if ($product_user) {
        $creator = get_userdata($product_user);
        if ($creator && $creator->user_email) {
            $blog_name = wp_specialchars_decode(get_option('blogname'), ENT_QUOTES);
            $subject = sprintf(__('Your product was removed from %s', 'nymia'), $blog_name);

            $message_lines = array();
            $message_lines[] = sprintf(__('Hello %s,', 'nymia'), $creator->display_name ? $creator->display_name : $creator->user_login);

            if ($product_title) {
                $message_lines[] = sprintf(__('We removed your product: %s', 'nymia'), $product_title);
            } else {
                $message_lines[] = __('We removed one of your products.', 'nymia');
            }

            if ($note) {
                $message_lines[] = '';
                $message_lines[] = __('Reason provided by the team:', 'nymia');
                $message_lines[] = $note;
            }

            $message_lines[] = '';
            $message_lines[] = sprintf(__('If you have any questions, reply to this email or contact %s support.', 'nymia'), $blog_name);
            $message_lines[] = '';
            $message_lines[] = sprintf(__('— %s Team', 'nymia'), $blog_name);

            $headers = array('Content-Type: text/plain; charset=UTF-8');
            wp_mail($creator->user_email, $subject, implode("\n", $message_lines), $headers);
        }
    }

    if ($removed_item && empty($product_title) && isset($removed_item['title'])) {
        $product_title = sanitize_text_field($removed_item['title']);
    }

    if ($removed_item) {
        $queue = get_option('nymia_deleted_products_queue', array());
        if (!is_array($queue)) {
            $queue = array();
        }

        $token = uniqid('prod_', true);

        $queue_entry = array(
            'token'      => $token,
            'type'       => $product_type,
            'product_id' => $product_id,
            'user_id'    => $product_user,
            'data'       => $removed_item,
            'title'      => $product_title,
            'note'       => $note,
            'deleted_at' => current_time('timestamp'),
        );

        array_unshift($queue, $queue_entry);
        if (count($queue) > 20) {
            $queue = array_slice($queue, 0, 20);
        }
        update_option('nymia_deleted_products_queue', $queue);
    }

    if (!function_exists('nymia_get_dashboard_metrics')) {
        require_once get_template_directory() . '/admin/dashboard-settings.php';
    }

    $metrics = nymia_get_dashboard_metrics();
    $products = isset($metrics['products']) ? $metrics['products'] : array();

    wp_send_json_success(array(
        'products' => $products,
        'deleted'  => isset($metrics['deleted']) ? $metrics['deleted'] : array(),
        'deleted_product' => $token ? array(
            'token' => $token,
            'title' => $product_title,
            'type'  => $product_type,
        ) : null,
    ));
}
add_action('wp_ajax_nymia_admin_delete_product', 'nymia_admin_delete_product');

/**
 * Restore a previously deleted product.
 */
function nymia_admin_restore_product() {
    check_ajax_referer('nymia_admin_restore_product', 'nonce');

    if (!current_user_can('delete_posts') && !current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('You do not have permission to restore products.', 'nymia')));
    }

    $token = isset($_POST['token']) ? sanitize_text_field(wp_unslash($_POST['token'])) : '';
    if (!$token) {
        wp_send_json_error(array('message' => __('Missing restore token.', 'nymia')));
    }

    $queue = get_option('nymia_deleted_products_queue', array());
    if (!is_array($queue) || empty($queue)) {
        wp_send_json_error(array('message' => __('No products available to restore.', 'nymia')));
    }

    $entry = null;
    foreach ($queue as $index => $item) {
        if (isset($item['token']) && $item['token'] === $token) {
            $entry = $item;
            unset($queue[$index]);
            break;
        }
    }

    if (!$entry) {
        wp_send_json_error(array('message' => __('Restore token has expired.', 'nymia')));
    }

    $queue = array_values($queue);
    update_option('nymia_deleted_products_queue', $queue);

    $product_type = isset($entry['type']) ? $entry['type'] : '';
    $product_id   = isset($entry['product_id']) ? (int) $entry['product_id'] : 0;
    $product_user = isset($entry['user_id']) ? (int) $entry['user_id'] : 0;
    $product_data = isset($entry['data']) ? $entry['data'] : array();
    $product_title = isset($entry['title']) ? $entry['title'] : '';

    if (!$product_type || empty($product_data)) {
        wp_send_json_error(array('message' => __('Unable to restore product data.', 'nymia')));
    }

    if (empty($product_title) && isset($product_data['title'])) {
        $product_title = sanitize_text_field($product_data['title']);
    }

    if ($product_type === 'audio') {
        $all_audio = get_transient('nymia_all_audio');
        $all_audio = is_array($all_audio) ? $all_audio : array();

        $entry_id = isset($product_data['id']) ? (int) $product_data['id'] : 0;
        $all_audio = array_values(array_filter($all_audio, static function ($item) use ($entry_id) {
            $item_id = isset($item['id']) ? (int) $item['id'] : 0;
            return $item_id !== $entry_id;
        }));
        array_unshift($all_audio, $product_data);
        $all_audio = array_slice($all_audio, 0, 100);
        set_transient('nymia_all_audio', $all_audio, 30 * DAY_IN_SECONDS);

        if ($product_user) {
            $user_audio = get_transient('nymia_user_audio_' . $product_user);
            $user_audio = is_array($user_audio) ? $user_audio : array();
            $user_audio = array_values(array_filter($user_audio, static function ($item) use ($entry_id) {
                $item_id = isset($item['id']) ? (int) $item['id'] : 0;
                return $item_id !== $entry_id;
            }));
            array_unshift($user_audio, $product_data);
            $user_audio = array_slice($user_audio, 0, 10);
            set_transient('nymia_user_audio_' . $product_user, $user_audio, 30 * DAY_IN_SECONDS);
        }
    } elseif ($product_type === 'ebook') {
        $all_ebooks = get_transient('nymia_all_ebooks');
        $all_ebooks = is_array($all_ebooks) ? $all_ebooks : array();

        $entry_id = isset($product_data['id']) ? (int) $product_data['id'] : 0;
        $all_ebooks = array_values(array_filter($all_ebooks, static function ($item) use ($entry_id) {
            $item_id = isset($item['id']) ? (int) $item['id'] : 0;
            return $item_id !== $entry_id;
        }));
        array_unshift($all_ebooks, $product_data);
        $all_ebooks = array_slice($all_ebooks, 0, 100);
        set_transient('nymia_all_ebooks', $all_ebooks, 30 * DAY_IN_SECONDS);

        if ($product_user) {
            $user_ebooks = get_transient('nymia_user_ebook_' . $product_user);
            $user_ebooks = is_array($user_ebooks) ? $user_ebooks : array();
            $user_ebooks = array_values(array_filter($user_ebooks, static function ($item) use ($entry_id) {
                $item_id = isset($item['id']) ? (int) $item['id'] : 0;
                return $item_id !== $entry_id;
            }));
            array_unshift($user_ebooks, $product_data);
            $user_ebooks = array_slice($user_ebooks, 0, 20);
            set_transient('nymia_user_ebook_' . $product_user, $user_ebooks, 30 * DAY_IN_SECONDS);
        }
    } else {
        wp_send_json_error(array('message' => __('Unsupported product type.', 'nymia')));
    }

    if ($product_user) {
        $creator = get_userdata($product_user);
        if ($creator && $creator->user_email) {
            $blog_name = wp_specialchars_decode(get_option('blogname'), ENT_QUOTES);
            $subject = sprintf(__('Your product was restored on %s', 'nymia'), $blog_name);
            $message_lines = array();
            $message_lines[] = sprintf(__('Hello %s,', 'nymia'), $creator->display_name ? $creator->display_name : $creator->user_login);
            if ($product_title) {
                $message_lines[] = sprintf(__('We restored your product: %s', 'nymia'), $product_title);
            } else {
                $message_lines[] = __('We restored one of your products.', 'nymia');
            }
            $message_lines[] = '';
            $message_lines[] = __('The item is now available again in the marketplace.', 'nymia');
            $message_lines[] = '';
            $message_lines[] = sprintf(__('— %s Team', 'nymia'), $blog_name);

            $headers = array('Content-Type: text/plain; charset=UTF-8');
            wp_mail($creator->user_email, $subject, implode("\n", $message_lines), $headers);
        }
    }

    if (!function_exists('nymia_get_dashboard_metrics')) {
        require_once get_template_directory() . '/admin/dashboard-settings.php';
    }

    $metrics = nymia_get_dashboard_metrics();
    $products = isset($metrics['products']) ? $metrics['products'] : array();

    wp_send_json_success(array(
        'products' => $products,
        'deleted'  => isset($metrics['deleted']) ? $metrics['deleted'] : array(),
        'restored_product' => array(
            'title' => $product_title,
            'type'  => $product_type,
        ),
    ));
}
add_action('wp_ajax_nymia_admin_restore_product', 'nymia_admin_restore_product');

/**
 * Search users for the admin dashboard (AJAX).
 */
function nymia_admin_search_users() {
    check_ajax_referer('nymia_admin_user_search', 'nonce');

    if (!current_user_can('list_users')) {
        wp_send_json_error(array('message' => __('You do not have permission to search users.', 'nymia')));
    }

    $term = isset($_POST['term']) ? sanitize_text_field(wp_unslash($_POST['term'])) : '';
    $role_filter = isset($_POST['role']) ? sanitize_key($_POST['role']) : '';

    $args = array(
        'number' => 25,
        'orderby' => 'registered',
        'order' => 'DESC',
    );

    if ($term !== '') {
        $args['search'] = '*' . esc_sql($term) . '*';
        $args['search_columns'] = array('user_login', 'user_email', 'display_name');
    }

    if ($role_filter === 'creator') {
        $args['role__in'] = array('administrator', 'author');
    } elseif ($role_filter === 'buyer') {
        $args['role__in'] = array('subscriber');
    }

    $users = get_users($args);

    $current_admin_id = get_current_user_id();
    $can_promote = current_user_can('promote_users');
    $can_delete_users = current_user_can('delete_users');
    $can_edit_users = current_user_can('edit_users');

    $data = array();
    foreach ($users as $wp_user) {
        $entry = nymia_format_admin_user_entry($wp_user, $current_admin_id, $can_promote, $can_delete_users, $can_edit_users);
        if (!empty($entry)) {
            $data[] = $entry;
        }
    }

    wp_send_json_success(array(
        'users' => $data,
    ));
}
add_action('wp_ajax_nymia_admin_search_users', 'nymia_admin_search_users');

// ==========================================
// INCLUDE ADMIN FILES
// ==========================================
require_once get_template_directory() . '/admin/admin-menu.php';
require_once get_template_directory() . '/admin/dashboard-settings.php';
require_once get_template_directory() . '/admin/general-settings.php';
require_once get_template_directory() . '/admin/social-login-settings.php';
require_once get_template_directory() . '/admin/zegocloud-settings.php';
require_once get_template_directory() . '/admin/stream-settings.php';
require_once get_template_directory() . '/admin/review-importer.php';
require_once get_template_directory() . '/admin/payment-settings.php';
require_once get_template_directory() . '/admin/stripe-settings.php';
require_once get_template_directory() . '/admin/payout-requests.php';
require_once get_template_directory() . '/admin/smtp-settings.php';

// ==========================================
// INCLUDE AUTHENTICATION FILES
// ==========================================
require_once get_template_directory() . '/auth/auth-functions.php';

// ==========================================
// SOCIAL LOGIN / OAUTH HANDLERS
// ==========================================

/**
 * Handle OAuth requests (Google, Facebook, Apple)
 */
function nymia_handle_oauth() {
    if (!isset($_GET['nymia_auth'])) {
        return;
    }
    
    $provider = sanitize_text_field($_GET['nymia_auth']);
    
    switch ($provider) {
        case 'google':
            nymia_google_oauth_init();
            break;
        case 'google_callback':
            nymia_google_oauth_callback();
            break;
        case 'facebook':
            nymia_facebook_oauth_init();
            break;
        case 'facebook_callback':
            nymia_facebook_oauth_callback();
            break;
        case 'apple':
            nymia_apple_oauth_init();
            break;
        case 'apple_callback':
            nymia_apple_oauth_callback();
            break;
    }
}
add_action('init', 'nymia_handle_oauth');

/**
 * Initialize Google OAuth flow
 */
function nymia_google_oauth_init() {
    $client_id = get_option('nymia_google_client_id');
    $redirect_uri = home_url('/?nymia_auth=google_callback');
    
    if (empty($client_id)) {
        wp_redirect(home_url('/?login=failed&error=google_not_configured'));
        exit;
    }
    
    $params = array(
        'client_id' => $client_id,
        'redirect_uri' => $redirect_uri,
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'access_type' => 'offline',
        'prompt' => 'consent'
    );
    
    $auth_url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    wp_redirect($auth_url);
    exit;
}

/**
 * Handle Google OAuth callback
 */
function nymia_google_oauth_callback() {
    if (!isset($_GET['code'])) {
        wp_redirect(home_url('/?login=failed&error=google_auth_failed'));
        exit;
    }
    
    $code = sanitize_text_field($_GET['code']);
    $client_id = get_option('nymia_google_client_id');
    $client_secret = get_option('nymia_google_client_secret');
    $redirect_uri = home_url('/?nymia_auth=google_callback');
    
    // Exchange code for access token
    $token_response = wp_remote_post('https://oauth2.googleapis.com/token', array(
        'body' => array(
            'code' => $code,
            'client_id' => $client_id,
            'client_secret' => $client_secret,
            'redirect_uri' => $redirect_uri,
            'grant_type' => 'authorization_code'
        )
    ));
    
    if (is_wp_error($token_response)) {
        wp_redirect(home_url('/?login=failed&error=google_token_error'));
        exit;
    }
    
    $token_data = json_decode(wp_remote_retrieve_body($token_response), true);
    
    if (!isset($token_data['access_token'])) {
        wp_redirect(home_url('/?login=failed&error=google_token_missing'));
        exit;
    }
    
    // Get user info
    $user_response = wp_remote_get('https://www.googleapis.com/oauth2/v2/userinfo', array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $token_data['access_token']
        )
    ));
    
    if (is_wp_error($user_response)) {
        wp_redirect(home_url('/?login=failed&error=google_user_error'));
        exit;
    }
    
    $user_data = json_decode(wp_remote_retrieve_body($user_response), true);
    
    if (!isset($user_data['email'])) {
        wp_redirect(home_url('/?login=failed&error=google_email_missing'));
        exit;
    }
    
    // Create or login user
    nymia_social_login_user($user_data['email'], $user_data['name'] ?? $user_data['given_name'], 'google', $user_data['picture'] ?? '');
}

/**
 * Initialize Facebook OAuth flow
 */
function nymia_facebook_oauth_init() {
    $app_id = get_option('nymia_facebook_app_id');
    $redirect_uri = home_url('/?nymia_auth=facebook_callback');
    
    if (empty($app_id)) {
        wp_redirect(home_url('/?login=failed&error=facebook_not_configured'));
        exit;
    }
    
    $params = array(
        'client_id' => $app_id,
        'redirect_uri' => $redirect_uri,
        'scope' => 'email,public_profile',
        'response_type' => 'code'
    );
    
    $auth_url = 'https://www.facebook.com/v18.0/dialog/oauth?' . http_build_query($params);
    wp_redirect($auth_url);
    exit;
}

/**
 * Handle Facebook OAuth callback
 */
function nymia_facebook_oauth_callback() {
    if (!isset($_GET['code'])) {
        wp_redirect(home_url('/?login=failed&error=facebook_auth_failed'));
        exit;
    }
    
    $code = sanitize_text_field($_GET['code']);
    $app_id = get_option('nymia_facebook_app_id');
    $app_secret = get_option('nymia_facebook_app_secret');
    $redirect_uri = home_url('/?nymia_auth=facebook_callback');
    
    // Exchange code for access token
    $token_response = wp_remote_post('https://graph.facebook.com/v18.0/oauth/access_token', array(
        'body' => array(
            'client_id' => $app_id,
            'client_secret' => $app_secret,
            'redirect_uri' => $redirect_uri,
            'code' => $code
        )
    ));
    
    if (is_wp_error($token_response)) {
        wp_redirect(home_url('/?login=failed&error=facebook_token_error'));
        exit;
    }
    
    $token_data = json_decode(wp_remote_retrieve_body($token_response), true);
    
    if (!isset($token_data['access_token'])) {
        wp_redirect(home_url('/?login=failed&error=facebook_token_missing'));
        exit;
    }
    
    // Get user info
    $user_response = wp_remote_get('https://graph.facebook.com/v18.0/me?fields=id,name,email,picture&access_token=' . urlencode($token_data['access_token']));
    
    if (is_wp_error($user_response)) {
        wp_redirect(home_url('/?login=failed&error=facebook_user_error'));
        exit;
    }
    
    $user_data = json_decode(wp_remote_retrieve_body($user_response), true);
    
    if (!isset($user_data['email'])) {
        wp_redirect(home_url('/?login=failed&error=facebook_email_missing'));
        exit;
    }
    
    $picture_url = isset($user_data['picture']['data']['url']) ? $user_data['picture']['data']['url'] : '';
    
    // Create or login user
    nymia_social_login_user($user_data['email'], $user_data['name'] ?? '', 'facebook', $picture_url);
}

/**
 * Initialize Apple OAuth flow
 */
function nymia_apple_oauth_init() {
    $client_id = get_option('nymia_apple_client_id');
    $redirect_uri = home_url('/?nymia_auth=apple_callback');
    
    if (empty($client_id)) {
        wp_redirect(home_url('/?login=failed&error=apple_not_configured'));
        exit;
    }
    
    // Generate state and nonce for security
    $state = wp_generate_password(32, false);
    set_transient('nymia_apple_state_' . $state, $state, 600); // 10 minutes
    
    $params = array(
        'client_id' => $client_id,
        'redirect_uri' => $redirect_uri,
        'response_type' => 'code id_token',
        'scope' => 'email name',
        'response_mode' => 'form_post',
        'state' => $state
    );
    
    $auth_url = 'https://appleid.apple.com/auth/authorize?' . http_build_query($params);
    wp_redirect($auth_url);
    exit;
}

/**
 * Handle Apple OAuth callback
 */
function nymia_apple_oauth_callback() {
    if (!isset($_POST['code']) && !isset($_POST['id_token'])) {
        wp_redirect(home_url('/?login=failed&error=apple_auth_failed'));
        exit;
    }
    
    // Apple sends POST data
    $code = isset($_POST['code']) ? sanitize_text_field($_POST['code']) : '';
    $id_token = isset($_POST['id_token']) ? sanitize_text_field($_POST['id_token']) : '';
    $state = isset($_POST['state']) ? sanitize_text_field($_POST['state']) : '';
    
    // Verify state
    if (empty($state) || !get_transient('nymia_apple_state_' . $state)) {
        wp_redirect(home_url('/?login=failed&error=apple_state_invalid'));
        exit;
    }
    delete_transient('nymia_apple_state_' . $state);
    
    if (empty($id_token)) {
        wp_redirect(home_url('/?login=failed&error=apple_token_missing'));
        exit;
    }
    
    // Decode ID token (simplified - in production, verify JWT signature)
    $token_parts = explode('.', $id_token);
    if (count($token_parts) < 2) {
        wp_redirect(home_url('/?login=failed&error=apple_token_invalid'));
        exit;
    }
    
    $payload = json_decode(base64_decode($token_parts[1]), true);
    
    if (!isset($payload['email'])) {
        wp_redirect(home_url('/?login=failed&error=apple_email_missing'));
        exit;
    }
    
    $name = '';
    if (isset($_POST['user']) && is_string($_POST['user'])) {
        $user_data = json_decode(stripslashes($_POST['user']), true);
        if (isset($user_data['name'])) {
            $given_name = $user_data['name']['firstName'] ?? '';
            $family_name = $user_data['name']['lastName'] ?? '';
            $name = trim($given_name . ' ' . $family_name);
        }
    }
    
    // Create or login user
    nymia_social_login_user($payload['email'], $name, 'apple', '');
}

/**
 * Create or login user from social provider
 */
function nymia_social_login_user($email, $name, $provider, $avatar_url = '') {
    // Check if user exists by email
    $user = get_user_by('email', $email);
    
    if ($user) {
        // User exists, log them in
        wp_set_current_user($user->ID);
        wp_set_auth_cookie($user->ID, true);
        
        // Update meta if needed
        update_user_meta($user->ID, 'social_provider', $provider);
        if (!empty($avatar_url)) {
            update_user_meta($user->ID, 'social_avatar', $avatar_url);
        }
        
        wp_redirect(home_url('/dashboard'));
        exit;
    }
    
    // User doesn't exist, create new account
    $username = sanitize_user($email);
    $username_base = $username;
    $counter = 1;
    
    // Ensure unique username
    while (username_exists($username)) {
        $username = $username_base . $counter;
        $counter++;
    }
    
    // Generate random password
    $password = wp_generate_password(24, true, true);
    
    // Create user
    $user_id = wp_create_user($username, $password, $email);
    
    if (is_wp_error($user_id)) {
        wp_redirect(home_url('/?registration=error&error=' . urlencode($user_id->get_error_message())));
        exit;
    }
    
    // Set default role
    $user_obj = new WP_User($user_id);
    $user_obj->set_role('subscriber');
    
    // Update user metadata
    if (!empty($name)) {
        $name_parts = explode(' ', $name, 2);
        update_user_meta($user_id, 'first_name', $name_parts[0]);
        if (isset($name_parts[1])) {
            update_user_meta($user_id, 'last_name', $name_parts[1]);
        }
    }
    
    update_user_meta($user_id, 'social_provider', $provider);
    update_user_meta($user_id, 'email_verified', '1'); // Social logins are pre-verified
    
    if (!empty($avatar_url)) {
        update_user_meta($user_id, 'social_avatar', $avatar_url);
    }
    
    // Auto-login
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id, true);
    
    wp_redirect(home_url('/dashboard'));
    exit;
}


// ==========================================
// INCLUDE FOLLOWERS SYSTEM FILES
// ==========================================
require_once get_template_directory() . '/followers/includes/followers-functions.php';

// ==========================================
// INCLUDE NOTIFICATION SYSTEM FILES
// ==========================================
require_once get_template_directory() . '/notifications/includes/notification-functions.php';

// ==========================================
// ZEGO Cloud helpers and AJAX
// ==========================================
function nymia_zego_generate_token($appId, $userId, $serverSecret, $expireSeconds = 3600) {
    $now = time();
    $payload = array(
        'app_id' => intval($appId),
        'user_id' => (string)$userId,
        'ctime' => $now,
        'expire' => $expireSeconds,
        'nonce' => wp_generate_password(12, false, false)
    );
    $data = json_encode($payload);
    $sig = hash_hmac('sha256', $data, $serverSecret);
    return base64_encode($data . '.' . $sig);
}

function nymia_zego_create_room() {
    if (!is_user_logged_in()) { wp_send_json_error(array('message' => 'Not logged in')); return; }
    $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
    if (!wp_verify_nonce($nonce, 'nymia_zego_action')) { wp_send_json_error(array('message' => 'Security error')); return; }
    $appId = trim(get_option('nymia_zego_app_id', ''));
    $secret = trim(get_option('nymia_zego_server_secret', ''));
    if ($appId === '' || $secret === '') { wp_send_json_error(array('message' => 'ZEGO not configured')); return; }
    $roomId = 'room_' . get_current_user_id() . '_' . time();
    $userId = 'u' . get_current_user_id();
    $env = get_option('nymia_zego_env', 'production');
    $token = nymia_zego_generate_token($appId, $userId, $secret, 3600);
    $rooms = get_transient('nymia_zego_rooms'); if (!is_array($rooms)) $rooms = array();
    
    // Get creator profile data
    $creator_id = get_current_user_id();
    $creator = get_user_by('ID', $creator_id);
    $creator_name = $creator ? $creator->display_name : 'User';
    
    // Get avatar
    $custom_avatar = get_user_meta($creator_id, 'custom_avatar', true);
    $avatar = $custom_avatar ? $custom_avatar : get_avatar_url($creator_id, array('size' => 150));
    
    // Get cover photo
    $cover_photo = get_user_meta($creator_id, 'cover_image', true);
    if (!$cover_photo) {
        $cover_photo = ''; // Empty string to use gradient fallback
    }
    
    $rooms[$roomId] = array(
        'creator' => $creator_id,
        'title' => sanitize_text_field($_POST['title'] ?? 'Live'),
        'created' => time(),
        'creator_name' => $creator_name,
        'creator_avatar' => $avatar,
        'cover_photo' => $cover_photo,
        'viewers' => 0,
        'viewer_list' => array()
    );
    set_transient('nymia_zego_rooms', $rooms, 6 * HOUR_IN_SECONDS);
    $resp = array('appId' => intval($appId), 'roomId' => $roomId, 'userId' => $userId, 'token' => $token, 'env' => $env);
    if ($env === 'test') { $resp['serverSecret'] = $secret; }
    wp_send_json_success($resp);
}
add_action('wp_ajax_nymia_zego_create_room', 'nymia_zego_create_room');

function nymia_zego_list_rooms() {
    $rooms = get_transient('nymia_zego_rooms'); if (!is_array($rooms)) $rooms = array();
    $list = array();
    foreach ($rooms as $roomId => $r) {
        $roomData = array(
            'roomId' => $roomId, 
            'title' => $r['title']
        );
        // Include creator profile data if available
        if (isset($r['creator_name'])) {
            $roomData['creator_name'] = $r['creator_name'];
        }
        if (isset($r['creator_avatar'])) {
            $roomData['creator_avatar'] = $r['creator_avatar'];
        }
        if (isset($r['cover_photo'])) {
            $roomData['cover_photo'] = $r['cover_photo'];
        }
        // Include viewer count
        if (isset($r['viewers'])) {
            $roomData['viewers'] = intval($r['viewers']);
        } else {
            $roomData['viewers'] = 0;
        }
        
        // If profile data is missing, try to get it from user
        if (!isset($r['creator_name']) || !isset($r['creator_avatar']) || !isset($r['cover_photo'])) {
            $creator_id = isset($r['creator']) ? $r['creator'] : 0;
            if ($creator_id > 0) {
                $creator = get_user_by('ID', $creator_id);
                if ($creator) {
                    if (!isset($roomData['creator_name'])) {
                        $roomData['creator_name'] = $creator->display_name ?: $creator->user_login;
                    }
                    if (!isset($roomData['creator_avatar'])) {
                        $custom_avatar = get_user_meta($creator_id, 'custom_avatar', true);
                        $roomData['creator_avatar'] = $custom_avatar ? $custom_avatar : get_avatar_url($creator_id, array('size' => 150));
                    }
                    if (!isset($roomData['cover_photo'])) {
                        $cover_photo = get_user_meta($creator_id, 'cover_image', true);
                        if (!$cover_photo) {
                            // Use a gradient background as fallback instead of profile.png
                            $roomData['cover_photo'] = '';
                        } else {
                            $roomData['cover_photo'] = $cover_photo;
                        }
                    }
                }
            }
        }
        
        $list[] = $roomData;
    }
    wp_send_json_success(array('rooms' => $list));
}
add_action('wp_ajax_nymia_zego_list_rooms', 'nymia_zego_list_rooms');
add_action('wp_ajax_nopriv_nymia_zego_list_rooms', 'nymia_zego_list_rooms');

function nymia_zego_join_room() {
    $appId = trim(get_option('nymia_zego_app_id', ''));
    $secret = trim(get_option('nymia_zego_server_secret', ''));
    if ($appId === '' || $secret === '') { wp_send_json_error(array('message' => 'ZEGO not configured')); return; }
    $roomId = sanitize_text_field($_POST['roomId'] ?? ''); if ($roomId === '') { wp_send_json_error(array('message' => 'Invalid room')); return; }
    $userId = is_user_logged_in() ? ('u' . get_current_user_id()) : ('guest_' . wp_generate_password(6, false, false));
    $env = get_option('nymia_zego_env', 'production');
    $token = nymia_zego_generate_token($appId, $userId, $secret, 3600);
    
    // Increment viewer count
    $rooms = get_transient('nymia_zego_rooms'); if (!is_array($rooms)) $rooms = array();
    if (isset($rooms[$roomId])) {
        if (!isset($rooms[$roomId]['viewers'])) $rooms[$roomId]['viewers'] = 0;
        if (!isset($rooms[$roomId]['viewer_list'])) $rooms[$roomId]['viewer_list'] = array();
        
        // Only count unique viewers
        if (!in_array($userId, $rooms[$roomId]['viewer_list'])) {
            $rooms[$roomId]['viewers']++;
            $rooms[$roomId]['viewer_list'][] = $userId;
            set_transient('nymia_zego_rooms', $rooms, 6 * HOUR_IN_SECONDS);
        }
    }
    
    $resp = array('appId' => intval($appId), 'roomId' => $roomId, 'userId' => $userId, 'token' => $token, 'env' => $env);
    if ($env === 'test') { $resp['serverSecret'] = $secret; }
    wp_send_json_success($resp);
}
add_action('wp_ajax_nymia_zego_join_room', 'nymia_zego_join_room');
add_action('wp_ajax_nopriv_nymia_zego_join_room', 'nymia_zego_join_room');

function nymia_zego_get_user_history() {
    if (!is_user_logged_in()) { wp_send_json_error(array('message' => 'Not logged in')); return; }
    $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
    if (!wp_verify_nonce($nonce, 'nymia_zego_action')) { wp_send_json_error(array('message' => 'Security error')); return; }
    $rooms = get_transient('nymia_zego_rooms'); if (!is_array($rooms)) $rooms = array();
    $userId = get_current_user_id();
    $userRooms = array();
    foreach ($rooms as $roomId => $r) {
        if (isset($r['creator']) && $r['creator'] == $userId) {
            $userRooms[] = array(
                'roomId' => $roomId,
                'title' => isset($r['title']) ? $r['title'] : 'Untitled Stream',
                'created' => isset($r['created']) ? $r['created'] : time(),
                'duration' => isset($r['duration']) ? $r['duration'] : 0,
                'viewers' => isset($r['viewers']) ? $r['viewers'] : 0,
                'status' => 'completed'
            );
        }
    }
    // Sort by created date (newest first)
    usort($userRooms, function($a, $b) { return $b['created'] - $a['created']; });
    wp_send_json_success(array('streams' => array_slice($userRooms, 0, 10))); // Last 10 streams
}
add_action('wp_ajax_nymia_zego_get_user_history', 'nymia_zego_get_user_history');

function nymia_zego_delete_room() {
    if (!is_user_logged_in()) { wp_send_json_error(array('message' => 'Not logged in')); return; }
    $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
    if (!wp_verify_nonce($nonce, 'nymia_zego_action')) { wp_send_json_error(array('message' => 'Security error')); return; }
    $roomId = sanitize_text_field($_POST['roomId'] ?? ''); if ($roomId === '') { wp_send_json_error(array('message' => 'Invalid room')); return; }
    $rooms = get_transient('nymia_zego_rooms'); if (!is_array($rooms)) $rooms = array();
    $userId = get_current_user_id();
    // Check if user owns this room
    if (isset($rooms[$roomId]) && isset($rooms[$roomId]['creator']) && $rooms[$roomId]['creator'] == $userId) {
        unset($rooms[$roomId]);
        set_transient('nymia_zego_rooms', $rooms, 6 * HOUR_IN_SECONDS);
        wp_send_json_success(array('message' => 'Stream deleted successfully'));
    } else {
        wp_send_json_error(array('message' => 'Cannot delete stream'));
    }
}
add_action('wp_ajax_nymia_zego_delete_room', 'nymia_zego_delete_room');

// ==========================================
// LIVE SEARCH FUNCTIONALITY
// ==========================================
/**
 * LIVE SEARCH AJAX HANDLER
 * ------------------------
 * Handles live search requests for users, posts, audio, and ebooks
 * Returns JSON results for dropdown display
 * 
 * Hooks into: wp_ajax_nymia_live_search, wp_ajax_nopriv_nymia_live_search
 */
function nymia_live_search_handler() {
    // Only allow logged-in users to search
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to search.', 'nymia')), 401);
        return;
    }

    check_ajax_referer('nymia_live_search', 'nonce');

    $query = isset($_POST['query']) ? sanitize_text_field(trim($_POST['query'])) : '';
    $query = wp_unslash($query);

    if (empty($query) || strlen($query) < 2) {
        wp_send_json_success(array(
            'users' => array(),
            'posts' => array(),
            'audio' => array(),
            'ebooks' => array(),
        ));
        return;
    }

    $results = array(
        'users' => array(),
        'posts' => array(),
        'audio' => array(),
        'ebooks' => array(),
    );

    // CHECK: If search starts with "@" (user search only)
    $is_user_search = (strpos($query, '@') === 0);
    $username_search = $is_user_search ? substr($query, 1) : $query;

    // 1. SEARCH USERS (if @username or general search)
    if ($is_user_search || !$is_user_search) {
        $user_search_query = $is_user_search ? $username_search : $query;
        
        $users = get_users(array(
            'search' => '*' . esc_attr($user_search_query) . '*',
            'search_columns' => array('user_login', 'user_nicename', 'display_name'),
            'number' => 5,
        ));

        foreach ($users as $user) {
            $user_id = intval($user->ID);
            $user_name = $user->display_name ?: $user->user_login;
            $user_username = '@' . $user->user_login;
            
            // Get avatar
            $user_avatar = get_avatar_url($user_id, array('size' => 64));
            $custom_avatar = get_user_meta($user_id, 'custom_avatar', true);
            if ($custom_avatar) {
                $user_avatar = esc_url($custom_avatar);
            }

            $results['users'][] = array(
                'id' => $user_id,
                'name' => esc_html($user_name),
                'username' => esc_html($user_username),
                'avatar' => esc_url($user_avatar),
                'profile_url' => home_url('/profile/?username=' . urlencode($user->user_login)),
            );
        }
    }

    // 2. SEARCH SOCIAL POSTS (if not @username search)
    if (!$is_user_search) {
        $posts_query = new WP_Query(array(
            'post_type' => 'nymia_social_post',
            'post_status' => 'publish',
            's' => $query,
            'posts_per_page' => 5,
            'orderby' => 'relevance',
            'order' => 'DESC',
        ));

        if ($posts_query->have_posts()) {
            while ($posts_query->have_posts()) {
                $posts_query->the_post();
                $post_id = get_the_ID();
                $post_data = nymia_prepare_social_post_payload(get_post());
                
                $results['posts'][] = array(
                    'id' => $post_id,
                    'title' => esc_html($post_data['title']),
                    'excerpt' => esc_html($post_data['excerpt']),
                    'image' => esc_url($post_data['image']),
                    'author_name' => esc_html($post_data['author_name']),
                    'url' => home_url('/single-post/?post_id=' . $post_id),
                );
            }
            wp_reset_postdata();
        }
    }

    // 3. SEARCH AUDIO (if not @username search)
    if (!$is_user_search) {
        $all_audio = get_transient('nymia_all_audio');
        if ($all_audio && is_array($all_audio)) {
            $search_lower = strtolower($query);
            $audio_count = 0;
            
            foreach ($all_audio as $audio) {
                if ($audio_count >= 5) break;
                
                $audio_title = isset($audio['title']) ? strtolower($audio['title']) : '';
                $creator_name = isset($audio['creator_name']) ? strtolower($audio['creator_name']) : '';
                
                if (strpos($audio_title, $search_lower) !== false || strpos($creator_name, $search_lower) !== false) {
                    $audio_id = isset($audio['id']) ? intval($audio['id']) : 0;
                    $user_id = isset($audio['user_id']) ? intval($audio['user_id']) : 0;
                    
                    $cover_image = isset($audio['cover_image']) ? $audio['cover_image'] : '';
                    $cover_image = nymia_normalize_media_url($cover_image);
                    if (empty($cover_image) && $audio_id) {
                        $meta_cover = get_post_meta($audio_id, '_nymia_audio_cover_image', true);
                        $cover_image = nymia_normalize_media_url($meta_cover);
                    }
                    if (empty($cover_image) && $user_id) {
                        $user_cover = get_user_meta($user_id, 'cover_image', true);
                        $cover_image = nymia_normalize_media_url($user_cover);
                    }
                    if (empty($cover_image)) {
                        $cover_image = get_template_directory_uri() . '/assets/images/audio-placeholder.jpg';
                    }

                    $results['audio'][] = array(
                        'id' => $audio_id,
                        'title' => esc_html($audio['title'] ?? 'Untitled'),
                        'creator' => esc_html($audio['creator_name'] ?? 'Unknown'),
                        'image' => esc_url($cover_image),
                        'url' => home_url('/single-audio/?user_id=' . $user_id . '&track_id=' . $audio_id),
                    );
                    $audio_count++;
                }
            }
        }
    }

    // 4. SEARCH EBOOKS (if not @username search)
    if (!$is_user_search) {
        $all_ebooks = get_transient('nymia_all_ebooks');
        if ($all_ebooks && is_array($all_ebooks)) {
            $search_lower = strtolower($query);
            $ebook_count = 0;
            
            foreach ($all_ebooks as $ebook) {
                if ($ebook_count >= 5) break;
                
                $ebook_title = isset($ebook['title']) ? strtolower($ebook['title']) : '';
                $author_name = isset($ebook['author']) ? strtolower($ebook['author']) : '';
                
                if (strpos($ebook_title, $search_lower) !== false || strpos($author_name, $search_lower) !== false) {
                    $ebook_id = isset($ebook['id']) ? (string)$ebook['id'] : '';
                    $thumbnail = isset($ebook['thumbnail']) ? $ebook['thumbnail'] : '';
                    if (empty($thumbnail)) {
                        $thumbnail = get_template_directory_uri() . '/assets/images/ebook-placeholder.jpg';
                    }

                    $results['ebooks'][] = array(
                        'id' => $ebook_id,
                        'title' => esc_html($ebook['title'] ?? 'Untitled'),
                        'author' => esc_html($ebook['author'] ?? 'Unknown'),
                        'thumbnail' => esc_url($thumbnail),
                        'url' => home_url('/single-ebook/?ebook=' . urlencode($ebook_id)),
                    );
                    $ebook_count++;
                }
            }
        }
    }

    wp_send_json_success($results);
}
add_action('wp_ajax_nymia_live_search', 'nymia_live_search_handler');
add_action('wp_ajax_nopriv_nymia_live_search', 'nymia_live_search_handler');

// ========================================
// CREATOR STRIPE PAYOUT PROFILE
// ========================================

if (!function_exists('nymia_get_creator_stripe_profile')) {
    /**
     * Returns sanitized Stripe payout profile data for a creator.
     */
    function nymia_get_creator_stripe_profile($user_id = 0) {
        $user_id = $user_id ? intval($user_id) : get_current_user_id();
        if (!$user_id) {
            return array(
                'email'              => '',
                'account_id'         => '',
                'status'             => 'not_connected',
                'status_label'       => __('Not Connected', 'nymia'),
                'status_description' => __('Add your Stripe details to start receiving payouts.', 'nymia'),
            );
        }

        $email = sanitize_email(get_user_meta($user_id, 'nymia_stripe_payout_email', true));
        $account_id = sanitize_text_field(get_user_meta($user_id, 'nymia_stripe_account_id', true));
        $status_meta = sanitize_text_field(get_user_meta($user_id, 'nymia_stripe_payout_status', true));

        if (!empty($account_id)) {
            $status = 'connected';
            $status_label = __('Connected', 'nymia');
            $status_description = __('Stripe Connect details stored. Admin can trigger payouts to this account.', 'nymia');
        } elseif (!empty($email)) {
            $status = 'pending';
            $status_label = __('Pending Review', 'nymia');
            $status_description = __('Your payout details were sent to the admin. You will be notified once verified.', 'nymia');
        } else {
            $status = 'not_connected';
            $status_label = __('Not Connected', 'nymia');
            $status_description = __('Add your Stripe details to start receiving payouts.', 'nymia');
        }

        if ($status_meta === 'disabled') {
            $status = 'disabled';
            $status_label = __('Disabled', 'nymia');
            $status_description = __('The admin disabled Stripe payouts for this account. Contact support for help.', 'nymia');
        }

        $last_updated = intval(get_user_meta($user_id, 'nymia_stripe_profile_updated', true));

        return array(
            'email'              => $email,
            'account_id'         => $account_id,
            'status'             => $status,
            'status_label'       => $status_label,
            'status_description' => $status_description,
            'last_updated'       => $last_updated,
        );
    }
}

/**
 * AJAX handler to save Stripe payout details for the logged-in creator.
 */
function nymia_save_stripe_payout_method() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to update payout details.', 'nymia')), 403);
    }

    check_ajax_referer('nymia_save_stripe_payout', 'nonce');

    $user_id = get_current_user_id();
    if (!$user_id) {
        wp_send_json_error(array('message' => __('Unable to determine user.', 'nymia')), 400);
    }

    $email_raw = isset($_POST['stripe_email']) ? wp_unslash($_POST['stripe_email']) : '';
    $account_id_raw = isset($_POST['stripe_account_id']) ? wp_unslash($_POST['stripe_account_id']) : '';

    $email = sanitize_email($email_raw);
    $account_id = sanitize_text_field($account_id_raw);

    if (empty($email) && empty($account_id)) {
        wp_send_json_error(array('message' => __('Provide at least a Stripe email or account ID.', 'nymia')), 400);
    }

    if (!empty($email_raw) && empty($email)) {
        wp_send_json_error(array('message' => __('Invalid Stripe email address.', 'nymia')), 400);
    }

    if (!empty($account_id) && stripos($account_id, 'acct_') !== 0) {
        wp_send_json_error(array('message' => __('Stripe account IDs must start with acct_.', 'nymia')), 400);
    }

    update_user_meta($user_id, 'nymia_stripe_payout_email', $email);
    update_user_meta($user_id, 'nymia_stripe_account_id', $account_id);
    update_user_meta($user_id, 'nymia_stripe_profile_updated', time());

    if (!empty($account_id)) {
        update_user_meta($user_id, 'nymia_stripe_payout_status', 'connected');
    } elseif (!empty($email)) {
        update_user_meta($user_id, 'nymia_stripe_payout_status', 'pending');
    }

    $profile = nymia_get_creator_stripe_profile($user_id);

    wp_send_json_success(array(
        'message' => __('Stripe payout details saved.', 'nymia'),
        'profile' => $profile,
    ));
}
add_action('wp_ajax_nymia_save_stripe_payout_method', 'nymia_save_stripe_payout_method');

// ========================================
// CREATOR PAYOUT REQUESTS
// ========================================

function nymia_register_payout_request_cpt() {
    $labels = array(
        'name'          => __('Payout Requests', 'nymia'),
        'singular_name' => __('Payout Request', 'nymia'),
    );

    register_post_type('nymia_payout_request', array(
        'labels'              => $labels,
        'public'              => false,
        'show_ui'             => false,
        'show_in_menu'        => false,
        'supports'            => array('title'),
        'capability_type'     => 'post',
        'has_archive'         => false,
        'rewrite'             => false,
    ));
}
add_action('init', 'nymia_register_payout_request_cpt');

function nymia_sum_payout_requests($creator_id, $statuses = array('pending')) {
    $creator_id = (int) $creator_id;
    if (!$creator_id || empty($statuses)) {
        return 0.0;
    }

    $query = new WP_Query(array(
        'post_type'      => 'nymia_payout_request',
        'post_status'    => $statuses,
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'meta_query'     => array(
            array(
                'key'   => '_creator_id',
                'value' => $creator_id,
                'compare' => '=',
                'type' => 'NUMERIC',
            ),
        ),
    ));

    $total = 0.0;
    if ($query->have_posts()) {
        foreach ($query->posts as $request_id) {
            $total += (float) get_post_meta($request_id, '_amount', true);
        }
    }
    wp_reset_postdata();

    return $total;
}

function nymia_get_creator_payout_requests($creator_id, $args = array()) {
    $defaults = array(
        'posts_per_page' => 10,
        'post_status'    => array('pending', 'publish', 'draft', 'future'),
    );
    $args = wp_parse_args($args, $defaults);
    $args['post_type'] = 'nymia_payout_request';
    $args['meta_query'] = array(
        array(
            'key'   => '_creator_id',
            'value' => (int) $creator_id,
            'compare' => '=',
            'type' => 'NUMERIC',
        ),
    );

    return new WP_Query($args);
}

function nymia_get_creator_payout_summary($creator_id, $context = array()) {
    $creator_id = (int) $creator_id;
    if (!$creator_id) {
        return array(
            'total_share'      => 0.0,
            'pending_window'   => 0.0,
            'pending_requests' => 0.0,
            'paid_total'       => 0.0,
            'available'        => 0.0,
        );
    }

    $lifetime = isset($context['lifetime']) ? $context['lifetime'] : nymia_collect_creator_charges($creator_id);
    $now_gmt = current_time('timestamp', true);
    $pending_window = isset($context['pending_window'])
        ? $context['pending_window']
        : nymia_collect_creator_charges($creator_id, $now_gmt - 7 * DAY_IN_SECONDS, $now_gmt);

    $total_share = isset($lifetime['share_amount']) ? (float) $lifetime['share_amount'] : nymia_calculate_creator_share(isset($lifetime['amount']) ? $lifetime['amount'] : 0);
    $pending_window_share = isset($pending_window['share_amount']) ? (float) $pending_window['share_amount'] : nymia_calculate_creator_share(isset($pending_window['amount']) ? $pending_window['amount'] : 0);

    $pending_requests_total = nymia_sum_payout_requests($creator_id, array('pending'));
    $approved_total = nymia_sum_payout_requests($creator_id, array('publish'));

    $available = max(0, $total_share - $pending_window_share - $pending_requests_total - $approved_total);

    return array(
        'total_share'      => $total_share,
        'pending_window'   => $pending_window_share,
        'pending_requests' => $pending_requests_total,
        'paid_total'       => $approved_total,
        'available'        => $available,
    );
}

function nymia_prepare_payout_history_payload($creator_id, $limit = 10) {
    $query = nymia_get_creator_payout_requests($creator_id, array(
        'posts_per_page' => $limit,
        'post_status'    => array('pending', 'publish', 'draft'),
        'orderby'        => 'date',
        'order'          => 'DESC',
    ));

    $history = array();
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $request_id = get_the_ID();
            $status = get_post_status($request_id);
            $submitted_ts = get_post_time('U', true, $request_id);
            $history[] = array(
                'id'        => $request_id,
                'amount'    => (float) get_post_meta($request_id, '_amount', true),
                'currency'  => get_post_meta($request_id, '_currency', true) ?: strtoupper(get_option('nymia_stripe_currency', 'USD')),
                'status'    => $status,
                'status_label' => $status === 'publish' ? __('Paid', 'nymia') : ($status === 'draft' ? __('Rejected', 'nymia') : __('Pending', 'nymia')),
                'submitted' => $submitted_ts ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $submitted_ts) : '',
                'note'      => get_post_meta($request_id, '_note', true),
                'admin_note'=> get_post_meta($request_id, '_admin_note', true),
                'transfer'  => get_post_meta($request_id, '_transfer_id', true),
            );
        }
        wp_reset_postdata();
    }

    return $history;
}

function nymia_request_payout() {
    check_ajax_referer('nymia_request_payout', 'nonce');

    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to request a payout.', 'nymia')), 403);
    }

    $creator_id = get_current_user_id();
    $amount = isset($_POST['amount']) ? (float) $_POST['amount'] : 0;
    $note = isset($_POST['note']) ? wp_kses_post($_POST['note']) : '';
    $currency = strtoupper(get_option('nymia_stripe_currency', 'USD'));
    $min_amount = (float) apply_filters('nymia_minimum_payout_amount', 10.0);

    if ($amount < $min_amount) {
        wp_send_json_error(array('message' => sprintf(__('Minimum payout amount is %s.', 'nymia'), nymia_format_currency_for_display($min_amount, $currency))));
    }

    $summary = nymia_get_creator_payout_summary($creator_id);
    if ($amount > $summary['available']) {
        wp_send_json_error(array('message' => __('Requested amount exceeds available balance.', 'nymia')));
    }

    $request_id = wp_insert_post(array(
        'post_type'   => 'nymia_payout_request',
        'post_status' => 'pending',
        'post_title'  => sprintf(__('Payout Request - %s', 'nymia'), wp_date(get_option('date_format') . ' ' . get_option('time_format'))),
        'post_author' => $creator_id,
    ));

    if (!$request_id) {
        wp_send_json_error(array('message' => __('Unable to create payout request. Please try again later.', 'nymia')));
    }

    update_post_meta($request_id, '_creator_id', $creator_id);
    update_post_meta($request_id, '_amount', $amount);
    update_post_meta($request_id, '_currency', $currency);
    update_post_meta($request_id, '_note', $note);
    update_post_meta($request_id, '_payout_status', 'pending');

    $updated_summary = nymia_get_creator_payout_summary($creator_id);
    $history = nymia_prepare_payout_history_payload($creator_id);

    wp_send_json_success(array(
        'message' => __('Payout request submitted successfully.', 'nymia'),
        'summary' => $updated_summary,
        'history' => $history,
    ));
}
add_action('wp_ajax_nymia_request_payout', 'nymia_request_payout');

function nymia_get_payout_history_ajax() {
    check_ajax_referer('nymia_request_payout', 'nonce');

    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to view payout history.', 'nymia')), 403);
    }

    $creator_id = get_current_user_id();
    $summary = nymia_get_creator_payout_summary($creator_id);
    $history = nymia_prepare_payout_history_payload($creator_id);

    wp_send_json_success(array(
        'summary' => $summary,
        'history' => $history,
    ));
}
add_action('wp_ajax_nymia_get_payout_history', 'nymia_get_payout_history_ajax');

function nymia_process_stripe_payout($creator_id, $amount, $currency) {
    $creator_id = (int) $creator_id;
    $amount = (float) $amount;
    if ($creator_id <= 0 || $amount <= 0) {
        return new WP_Error('invalid_data', __('Invalid payout information.', 'nymia'));
    }

    $destination_account = get_user_meta($creator_id, 'nymia_stripe_account_id', true);
    if (empty($destination_account)) {
        return new WP_Error('missing_account', __('Creator does not have a connected Stripe account.', 'nymia'));
    }

    $secret_key = get_option('nymia_stripe_secret_key', '');
    if (empty($secret_key)) {
        return new WP_Error('missing_keys', __('Stripe is not configured.', 'nymia'));
    }

    $transfer_data = array(
        'amount'      => (int) round($amount * 100),
        'currency'    => strtolower($currency),
        'destination' => $destination_account,
        'description' => sprintf(__('Payout to creator #%d', 'nymia'), $creator_id),
    );

    $response = wp_remote_post('https://api.stripe.com/v1/transfers', array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $secret_key,
        ),
        'body'    => $transfer_data,
        'timeout' => 30,
    ));

    if (is_wp_error($response)) {
        return $response;
    }

    $code = wp_remote_retrieve_response_code($response);
    $body = json_decode(wp_remote_retrieve_body($response), true);

    if ($code >= 400 || (isset($body['error']) && !empty($body['error']['message']))) {
        $message = isset($body['error']['message']) ? $body['error']['message'] : __('Stripe transfer failed.', 'nymia');
        return new WP_Error('stripe_error', $message);
    }

    return isset($body['id']) ? $body['id'] : true;
}

function nymia_handle_admin_payout_action() {
    if (!current_user_can('manage_options')) {
        wp_die(__('You do not have permission to perform this action.', 'nymia'));
    }

    check_admin_referer('nymia_payout_action');

    $request_id = isset($_POST['request_id']) ? (int) $_POST['request_id'] : 0;
    $action_type = isset($_POST['payout_action']) ? sanitize_key($_POST['payout_action']) : '';
    $admin_note = isset($_POST['admin_note']) ? wp_kses_post($_POST['admin_note']) : '';

    if (!$request_id || !$action_type) {
        wp_redirect(add_query_arg('nymia_payout_notice', 'invalid', wp_get_referer()));
        exit;
    }

    $creator_id = (int) get_post_meta($request_id, '_creator_id', true);
    $amount = (float) get_post_meta($request_id, '_amount', true);
    $currency = get_post_meta($request_id, '_currency', true) ?: strtoupper(get_option('nymia_stripe_currency', 'USD'));

    if ($action_type === 'approve') {
        $transfer = nymia_process_stripe_payout($creator_id, $amount, $currency);
        if (is_wp_error($transfer)) {
            update_post_meta($request_id, '_payout_status', 'failed');
            update_post_meta($request_id, '_admin_note', wp_strip_all_tags($transfer->get_error_message()));
            wp_redirect(add_query_arg('nymia_payout_notice', 'failed', wp_get_referer()));
            exit;
        }

        wp_update_post(array(
            'ID'          => $request_id,
            'post_status' => 'publish',
        ));
        update_post_meta($request_id, '_payout_status', 'approved');
        update_post_meta($request_id, '_transfer_id', is_string($transfer) ? $transfer : '');
        update_post_meta($request_id, '_approved_by', get_current_user_id());
        update_post_meta($request_id, '_approved_at', current_time('mysql'));
        update_post_meta($request_id, '_admin_note', $admin_note);
    } elseif ($action_type === 'reject') {
        wp_update_post(array(
            'ID'          => $request_id,
            'post_status' => 'draft',
        ));
        update_post_meta($request_id, '_payout_status', 'rejected');
        update_post_meta($request_id, '_admin_note', $admin_note);
    }

    wp_redirect(add_query_arg('nymia_payout_notice', 'updated', wp_get_referer()));
    exit;
}
add_action('admin_post_nymia_handle_payout_action', 'nymia_handle_admin_payout_action');

// ========================================
// CREATOR LIVE STREAM SCHEDULING
// ========================================

if (!function_exists('nymia_get_creator_stream_schedules')) {
    /**
     * Fetches upcoming live stream schedules for creator.
     */
    function nymia_get_creator_stream_schedules($user_id = 0) {
        $user_id = $user_id ? intval($user_id) : get_current_user_id();
        if (!$user_id) {
            return array();
        }
        $schedules = get_user_meta($user_id, 'nymia_live_stream_schedules', true);
        if (!is_array($schedules)) {
            return array();
        }
        $prepared = array();
        foreach ($schedules as $schedule) {
            if (empty($schedule['id']) || empty($schedule['start_timestamp'])) {
                continue;
            }
            $prepared[] = array(
                'id'              => sanitize_text_field($schedule['id']),
                'title'           => sanitize_text_field($schedule['title'] ?? ''),
                'start_timestamp' => intval($schedule['start_timestamp']),
                'duration'        => isset($schedule['duration']) ? absint($schedule['duration']) : 60,
                'created'         => isset($schedule['created']) ? intval($schedule['created']) : 0,
            );
        }
        return $prepared;
    }
}

if (!function_exists('nymia_save_creator_stream_schedules')) {
    function nymia_save_creator_stream_schedules($user_id, $schedules) {
        if (!$user_id) {
            return false;
        }
        if (!is_array($schedules)) {
            $schedules = array();
        }
        update_user_meta($user_id, 'nymia_live_stream_schedules', array_values($schedules));
        return true;
    }
}

function nymia_schedule_live_stream() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to schedule live streams.', 'nymia')), 403);
    }

    check_ajax_referer('nymia_schedule_live_stream', 'nonce');

    $user_id       = get_current_user_id();
    $title_raw     = isset($_POST['title']) ? wp_unslash($_POST['title']) : '';
    $start_raw     = isset($_POST['start_time']) ? wp_unslash($_POST['start_time']) : '';
    $duration_raw  = isset($_POST['duration']) ? wp_unslash($_POST['duration']) : '60';

    $title         = sanitize_text_field($title_raw);
    $duration      = max(10, min(480, absint($duration_raw))); // 10min to 8h

    if (empty($title)) {
        $title = __('Scheduled Stream', 'nymia');
    }

    if (empty($start_raw)) {
        wp_send_json_error(array('message' => __('Select a start time for your stream.', 'nymia')));
    }

    $start_timestamp = strtotime($start_raw);
    if (!$start_timestamp) {
        wp_send_json_error(array('message' => __('Invalid start time.', 'nymia')));
    }

    $current_timestamp = current_time('timestamp');
    if ($start_timestamp <= $current_timestamp + 300) { // at least 5 minutes ahead
        wp_send_json_error(array('message' => __('Please schedule at least 5 minutes in advance.', 'nymia')));
    }

    $schedules = nymia_get_creator_stream_schedules($user_id);

    // Prevent too many schedules
    if (count($schedules) >= 10) {
        wp_send_json_error(array('message' => __('You have reached the maximum number of scheduled streams.', 'nymia')));
    }

    $schedules[] = array(
        'id'              => uniqid('schedule_', true),
        'title'           => $title,
        'start_timestamp' => $start_timestamp,
        'duration'        => $duration,
        'created'         => $current_timestamp,
    );

    // Sort schedules by start time
    usort($schedules, function($a, $b) {
        return $a['start_timestamp'] <=> $b['start_timestamp'];
    });

    nymia_save_creator_stream_schedules($user_id, $schedules);

    wp_send_json_success(array(
        'message'   => __('Stream scheduled successfully.', 'nymia'),
        'schedules' => $schedules,
    ));
}
add_action('wp_ajax_nymia_schedule_live_stream', 'nymia_schedule_live_stream');

function nymia_delete_stream_schedule() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to manage schedules.', 'nymia')), 403);
    }

    check_ajax_referer('nymia_delete_stream_schedule', 'nonce');

    $user_id = get_current_user_id();
    $schedule_id = isset($_POST['schedule_id']) ? sanitize_text_field(wp_unslash($_POST['schedule_id'])) : '';
    if (empty($schedule_id)) {
        wp_send_json_error(array('message' => __('Missing schedule identifier.', 'nymia')));
    }

    $schedules = nymia_get_creator_stream_schedules($user_id);
    $updated = array();
    $found = false;
    foreach ($schedules as $schedule) {
        if ($schedule['id'] === $schedule_id) {
            $found = true;
            continue;
        }
        $updated[] = $schedule;
    }

    if (!$found) {
        wp_send_json_error(array('message' => __('Schedule not found.', 'nymia')));
    }

    nymia_save_creator_stream_schedules($user_id, $updated);

    wp_send_json_success(array(
        'message'   => __('Schedule removed.', 'nymia'),
        'schedules' => $updated,
    ));
}
add_action('wp_ajax_nymia_delete_stream_schedule', 'nymia_delete_stream_schedule');

// ========================================
// STRIPE CHECKOUT INTEGRATION
// ========================================

/**
 * CHECK IF USER HAS AUDIO ACCESS
 * -------------------------------
 * Checks if a user has purchased/accessed a specific audio track
 */
if (!function_exists('nymia_user_has_audio_access')) {
    function nymia_user_has_audio_access($user_id, $audio_id) {
        if (!$user_id || !$audio_id) {
            return false;
        }
        $unlocked = get_user_meta($user_id, 'nymia_audio_unlocked', true);
        if (!is_array($unlocked)) {
            return false;
        }
        $audio_id_str = (string)$audio_id;
        foreach ($unlocked as $id) {
            if ((string)$id === $audio_id_str) {
                return true;
            }
        }
        return false;
    }
}

/**
 * GRANT AUDIO ACCESS TO USER
 * ---------------------------
 * Adds an audio ID to user's unlocked list
 */
function nymia_grant_audio_access($user_id, $audio_id) {
    if (!$user_id || !$audio_id) {
        return false;
    }
    $unlocked = get_user_meta($user_id, 'nymia_audio_unlocked', true);
    if (!is_array($unlocked)) {
        $unlocked = array();
    }
    $audio_id_str = (string)$audio_id;
    $exists = false;
    foreach ($unlocked as $id) {
        if ((string)$id === $audio_id_str) {
            $exists = true;
            break;
        }
    }
    if (!$exists) {
        $unlocked[] = $audio_id_str;
        update_user_meta($user_id, 'nymia_audio_unlocked', array_values($unlocked));
    }
    return true;
}

/**
 * UPDATE AUDIO ACCESS FILTER
 * ---------------------------
 * Checks for purchased audio in the access filter
 */
function nymia_check_purchased_audio_access($allow, $user_id, $creator_id) {
    // This will be checked per track, not per creator
    // For now, just return the default allow status
    return $allow;
}
add_filter('nymia_user_can_access_paid_audio', 'nymia_check_purchased_audio_access', 10, 3);

/**
 * CREATE STRIPE CHECKOUT SESSION
 * -------------------------------
 * AJAX handler to create a Stripe Checkout Session for Audio or Ebook purchase
 */
function nymia_create_checkout_session() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in to purchase.', 'nymia')));
        return;
    }

    check_ajax_referer('nymia_checkout', 'nonce');

    $item_type = isset($_POST['item_type']) ? sanitize_text_field($_POST['item_type']) : '';
    $item_id = isset($_POST['item_id']) ? sanitize_text_field($_POST['item_id']) : '';

    if (!in_array($item_type, array('audio', 'ebook', 'offer', 'marketplace_offer'))) {
        wp_send_json_error(array('message' => __('Invalid item type.', 'nymia')));
        return;
    }

    if (empty($item_id)) {
        wp_send_json_error(array('message' => __('Invalid item ID.', 'nymia')));
        return;
    }

    // Get Stripe keys
    $stripe_secret_key = get_option('nymia_stripe_secret_key', '');
    $stripe_mode = get_option('nymia_stripe_mode', 'test');
    $currency = strtoupper(get_option('nymia_stripe_currency', 'USD'));

    if (empty($stripe_secret_key)) {
        wp_send_json_error(array('message' => __('Stripe is not configured. Please contact the administrator.', 'nymia')));
        return;
    }

    $item = null;
    $item_title = '';
    $item_price = 0;
    $item_image = '';
    $success_url = '';
    $cancel_url = '';
    $creator_id = 0;

    // Fetch item data
    if ($item_type === 'ebook') {
        $all_ebooks = function_exists('nymia_get_all_ebooks') ? nymia_get_all_ebooks() : array();
        foreach ($all_ebooks as $ebook) {
            if (!empty($ebook['id']) && (string)$ebook['id'] === (string)$item_id) {
                $item = $ebook;
                break;
            }
        }

        if (!$item) {
            wp_send_json_error(array('message' => __('Ebook not found.', 'nymia')));
            return;
        }

        // Check if already purchased
        $current_user_id = get_current_user_id();
        if (function_exists('nymia_user_has_ebook_access')) {
            if (nymia_user_has_ebook_access($current_user_id, $item_id)) {
                wp_send_json_error(array('message' => __('You already have access to this ebook.', 'nymia')));
                return;
            }
        }

        $creator_id = isset($item['user_id']) ? intval($item['user_id']) : 0;
        $item_title = $item['title'] ?? 'Ebook';
        $item_price = (float)($item['price'] ?? 0);
        $item_image = $item['thumbnail'] ?? $item['image'] ?? '';
        $success_url = add_query_arg(array(
            'type' => 'ebook',
            'id' => $item_id,
            'payment' => 'success',
            'session_id' => '{CHECKOUT_SESSION_ID}'
        ), home_url('/checkout'));
        $success_url = str_replace(array('%7B', '%7D'), array('{', '}'), $success_url);
        $cancel_url = home_url('/checkout?type=ebook&id=' . urlencode($item_id));

    } elseif ($item_type === 'audio') {
        $all_audio = get_transient('nymia_all_audio');
        if ($all_audio && is_array($all_audio)) {
            foreach ($all_audio as $audio) {
                if (!empty($audio['id']) && (string)$audio['id'] === (string)$item_id) {
                    $item = $audio;
                    break;
                }
            }
        }

        if (!$item) {
            wp_send_json_error(array('message' => __('Audio track not found.', 'nymia')));
            return;
        }

        // Check if already purchased
        $current_user_id = get_current_user_id();
        if (function_exists('nymia_user_has_audio_access')) {
            if (nymia_user_has_audio_access($current_user_id, $item_id)) {
                wp_send_json_error(array('message' => __('You already have access to this audio track.', 'nymia')));
                return;
            }
        }

        $creator_id = isset($item['user_id']) ? intval($item['user_id']) : 0;
        if (!$creator_id && !empty($item['id'])) {
            $owner_meta = nymia_get_audio_owner_id($item['id']);
            if ($owner_meta) {
                $creator_id = $owner_meta;
                nymia_sync_audio_creator_reference($item['id'], $creator_id);
            }
        }
        $item_title = $item['title'] ?? 'Audio Track';
        $item_price = (float)($item['price'] ?? 0);
        $item_image = $item['cover_image'] ?? '';
        $success_url = add_query_arg(array(
            'type' => 'audio',
            'id' => $item_id,
            'payment' => 'success',
            'session_id' => '{CHECKOUT_SESSION_ID}'
        ), home_url('/checkout'));
        $success_url = str_replace(array('%7B', '%7D'), array('{', '}'), $success_url);
        $cancel_url = home_url('/checkout?type=audio&id=' . urlencode($item_id));
    } elseif ($item_type === 'offer' || $item_type === 'marketplace_offer') {
        global $wpdb;
        $table_offers = $wpdb->prefix . 'marketplace_custom_offers';
        $offer = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_offers} WHERE id = %d", absint($item_id)), ARRAY_A);
        if (!$offer) {
            wp_send_json_error(array('message' => __('Custom offer not found.', 'nymia')));
            return;
        }

        $item_title = $offer['title'];
        $item_price = (float) $offer['amount'];
        $creator_id = $offer['rep_id'];
        if (!empty($offer['gig_id']) && class_exists('Nymia_Marketplace_Gigs')) {
            $gig = Nymia_Marketplace_Gigs::get_gig($offer['gig_id']);
            if ($gig && !empty($gig['thumbnail_url'])) {
                $item_image = $gig['thumbnail_url'];
            }
        }
        $success_url = add_query_arg(array(
            'type' => 'marketplace_offer',
            'id' => $item_id,
            'payment' => 'success',
            'session_id' => '{CHECKOUT_SESSION_ID}'
        ), home_url('/checkout'));
        $success_url = str_replace(array('%7B', '%7D'), array('{', '}'), $success_url);
        $cancel_url = home_url('/checkout?type=marketplace_offer&id=' . urlencode($item_id));
    }

    // Validate price
    if ($item_price <= 0) {
        wp_send_json_error(array('message' => __('Invalid price.', 'nymia')));
        return;
    }

    // Get current user
    $current_user = wp_get_current_user();
    $customer_email = $current_user->user_email;

    // Create Stripe Checkout Session
    $session_data = array(
        'payment_method_types' => array('card'),
        'mode' => 'payment',
        'success_url' => $success_url,
        'cancel_url' => $cancel_url,
        'customer_email' => $customer_email,
        'line_items' => array(
            array(
                'price_data' => array(
                    'currency' => strtolower($currency),
                    'product_data' => array(
                        'name' => $item_title,
                        'images' => !empty($item_image) ? array($item_image) : array(),
                    ),
                    'unit_amount' => round($item_price * 100), // Convert to cents
                ),
                'quantity' => 1,
            ),
        ),
        'metadata' => array(
            'item_type'  => $item_type,
            'item_id'    => $item_id,
            'user_id'    => $current_user->ID,
            'creator_id' => $creator_id ?: 0,
            'wp_site_url'=> home_url(),
        ),
    );

    // Create session via Stripe API
    $response = wp_remote_post('https://api.stripe.com/v1/checkout/sessions', array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $stripe_secret_key,
            'Content-Type' => 'application/x-www-form-urlencoded',
        ),
        'body' => http_build_query($session_data),
        'timeout' => 30,
    ));

    if (is_wp_error($response)) {
        wp_send_json_error(array('message' => __('Failed to create checkout session. Please try again.', 'nymia')));
        return;
    }

    $response_body = json_decode(wp_remote_retrieve_body($response), true);

    if (isset($response_body['id'])) {
        wp_send_json_success(array('sessionId' => $response_body['id']));
    } else {
        $error_message = isset($response_body['error']['message']) ? $response_body['error']['message'] : __('Failed to create checkout session.', 'nymia');
        wp_send_json_error(array('message' => $error_message));
    }
}
add_action('wp_ajax_nymia_create_checkout_session', 'nymia_create_checkout_session');

/**
 * STRIPE CHECKOUT SUCCESS HANDLER
 * --------------------------------
 * Handles successful payment and grants access
 */
function nymia_checkout_success_handler() {
    // This will be called via URL redirect from Stripe
    // Check for session_id in query params
    $session_id = isset($_GET['session_id']) ? sanitize_text_field($_GET['session_id']) : '';
    $item_type = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : '';
    $item_id = isset($_GET['id']) ? sanitize_text_field($_GET['id']) : '';

    // Debug logging
    error_log('NYMIA_CHECKOUT_SUCCESS: session_id=' . $session_id . ', type=' . $item_type . ', id=' . $item_id);

    if (empty($session_id) || empty($item_type) || empty($item_id)) {
        error_log('NYMIA_CHECKOUT_SUCCESS: Missing required parameters');
        wp_redirect(home_url('/'));
        exit;
    }

    // Verify session with Stripe
    $stripe_secret_key = get_option('nymia_stripe_secret_key', '');
    if (empty($stripe_secret_key)) {
        wp_redirect(home_url('/'));
        exit;
    }

    $response = wp_remote_get('https://api.stripe.com/v1/checkout/sessions/' . $session_id, array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $stripe_secret_key,
        ),
        'timeout' => 30,
    ));

    if (is_wp_error($response)) {
        wp_redirect(home_url('/checkout?type=' . urlencode($item_type) . '&id=' . urlencode($item_id) . '&error=verification'));
        exit;
    }

    $session = json_decode(wp_remote_retrieve_body($response), true);

    // Verify payment was successful
    if (!isset($session['payment_status']) || $session['payment_status'] !== 'paid') {
        wp_redirect(home_url('/checkout?type=' . urlencode($item_type) . '&id=' . urlencode($item_id) . '&error=payment'));
        exit;
    }

    // Verify metadata matches
    if (!isset($session['metadata']['item_type']) || !isset($session['metadata']['item_id']) || !isset($session['metadata']['user_id'])) {
        wp_redirect(home_url('/checkout?type=' . urlencode($item_type) . '&id=' . urlencode($item_id) . '&error=metadata'));
        exit;
    }

    $session_item_type = $session['metadata']['item_type'];
    $session_item_id = $session['metadata']['item_id'];
    $session_user_id = intval($session['metadata']['user_id']);
    $current_user_id = get_current_user_id();

    // Verify user matches
    if ($session_user_id !== $current_user_id) {
        wp_redirect(home_url('/login'));
        exit;
    }

    // Grant access
    if ($session_item_type === 'ebook') {
        // Always grant access when payment is successful (avoid duplicates)
        $unlocked = get_user_meta($current_user_id, 'nymia_ebooks_unlocked', true);
        if (!is_array($unlocked)) {
            $unlocked = array();
        }
        $ebook_id_str = (string)$session_item_id;
        $exists = false;
        foreach ($unlocked as $id) {
            if ((string)$id === $ebook_id_str) {
                $exists = true;
                break;
            }
        }
        if (!$exists) {
            $unlocked[] = $ebook_id_str;
            update_user_meta($current_user_id, 'nymia_ebooks_unlocked', array_values($unlocked));
        }

        // Store purchase record (check for duplicates)
        $purchases = get_user_meta($current_user_id, 'nymia_purchases', true);
        if (!is_array($purchases)) {
            $purchases = array();
        }
        $purchase_exists = false;
        foreach ($purchases as $purchase) {
            if (isset($purchase['session_id']) && $purchase['session_id'] === $session_id) {
                $purchase_exists = true;
                break;
            }
        }
        if (!$purchase_exists) {
            $purchases[] = array(
                'type' => 'ebook',
                'id' => $session_item_id,
                'session_id' => $session_id,
                'amount' => isset($session['amount_total']) ? ($session['amount_total'] / 100) : 0,
                'currency' => isset($session['currency']) ? strtoupper($session['currency']) : 'USD',
                'date' => current_time('mysql'),
            );
            update_user_meta($current_user_id, 'nymia_purchases', $purchases);
        }
        
        wp_redirect(home_url('/single-ebook?ebook=' . urlencode($session_item_id) . '&purchased=1'));
        exit;

    } elseif ($session_item_type === 'audio') {
        // ALWAYS grant access when payment is successful (avoid duplicates)
        $unlocked = get_user_meta($current_user_id, 'nymia_audio_unlocked', true);
        if (!is_array($unlocked)) {
            $unlocked = array();
        }
        $audio_id_str = (string)$session_item_id;
        $exists = false;
        foreach ($unlocked as $id) {
            if ((string)$id === $audio_id_str) {
                $exists = true;
                break;
            }
        }
        if (!$exists) {
            $unlocked[] = $audio_id_str;
            update_user_meta($current_user_id, 'nymia_audio_unlocked', array_values($unlocked));
        }

        // Store purchase record (check for duplicates by session_id)
        $purchases = get_user_meta($current_user_id, 'nymia_purchases', true);
        if (!is_array($purchases)) {
            $purchases = array();
        }
        $purchase_exists = false;
        foreach ($purchases as $purchase) {
            if (isset($purchase['session_id']) && $purchase['session_id'] === $session_id) {
                $purchase_exists = true;
                break;
            }
        }
        if (!$purchase_exists) {
            $purchases[] = array(
                'type' => 'audio',
                'id' => $session_item_id,
                'session_id' => $session_id,
                'amount' => isset($session['amount_total']) ? ($session['amount_total'] / 100) : 0,
                'currency' => isset($session['currency']) ? strtoupper($session['currency']) : 'USD',
                'date' => current_time('mysql'),
            );
            update_user_meta($current_user_id, 'nymia_purchases', $purchases);
        }
        
        // Get creator ID for redirect
        $all_audio = get_transient('nymia_all_audio');
        $creator_id = 0;
        if ($all_audio && is_array($all_audio)) {
            foreach ($all_audio as $audio) {
                if (!empty($audio['id']) && (string)$audio['id'] === (string)$session_item_id) {
                    $creator_id = isset($audio['user_id']) ? intval($audio['user_id']) : 0;
                    break;
                }
            }
        }
        
        // Also check user-specific transients if not found
        if (!$creator_id && $current_user_id > 0) {
            $user_audio = get_transient('nymia_user_audio_' . $current_user_id);
            if ($user_audio && is_array($user_audio)) {
                foreach ($user_audio as $audio) {
                    if (!empty($audio['id']) && (string)$audio['id'] === (string)$session_item_id) {
                        $creator_id = isset($audio['user_id']) ? intval($audio['user_id']) : ($current_user_id ?: 0);
                        break;
                    }
                }
            }
        }
        
        wp_redirect(home_url('/single-audio?track_id=' . urlencode($session_item_id) . '&user_id=' . $creator_id . '&purchased=1'));
        exit;
    } elseif ($session_item_type === 'marketplace_offer' || $session_item_type === 'offer') {
        global $wpdb;
        $table_offers = $wpdb->prefix . 'marketplace_custom_offers';
        $offer = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_offers} WHERE id = %d", absint($session_item_id)), ARRAY_A);
        if ($offer) {
            $order_id = absint($offer['wc_order_id']);
            if ($order_id) {
                // Fund the escrow milestone
                $table_escrow = $wpdb->prefix . 'marketplace_escrow_milestones';
                $wpdb->update(
                    $table_escrow,
                    array('status' => 'funded', 'funded_at' => current_time('mysql')),
                    array('wc_order_id' => $order_id)
                );
                update_post_meta($order_id, '_nymia_order_status', 'in-progress');
                update_post_meta($order_id, '_nymia_payment_status', 'paid');
                update_post_meta($order_id, '_nymia_escrow_funded', 1);

                if (!empty($offer['thread_id']) && class_exists('Nymia_Marketplace_Chat')) {
                    $amount_fmt = number_format((float) $offer['amount'], 2);
                    $msg_body = sprintf(
                        __('💳 Payment of $%s confirmed via Stripe! Escrow milestone is now funded and secured. Project has started.', 'nymia'),
                        $amount_fmt
                    );
                    Nymia_Marketplace_Chat::send_message($offer['thread_id'], $current_user_id, $msg_body, array(), 'system');
                }
            }
        }
        wp_redirect(home_url('/messages/?payment=success&order_id=' . ($order_id ?? 0)));
        exit;
    }
}

/**
 * AJAX HANDLER: Complete Marketplace Escrow Payment
 */
function nymia_ajax_complete_marketplace_payment() {
    check_ajax_referer('nymia_checkout', 'nonce');
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('Please log in.', 'nymia')));
        return;
    }

    $client_id = get_current_user_id();
    $offer_id  = absint($_POST['offer_id'] ?? 0);

    global $wpdb;
    $table_offers = $wpdb->prefix . 'marketplace_custom_offers';
    $offer = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_offers} WHERE id = %d", $offer_id), ARRAY_A);

    if ($offer) {
        $order_id = absint($offer['wc_order_id']);
        if (!$order_id && class_exists('Nymia_Marketplace_Gigs')) {
            $order_id = Nymia_Marketplace_Gigs::accept_custom_offer($offer_id, $client_id);
            if (is_wp_error($order_id)) {
                wp_send_json_error(array('message' => $order_id->get_error_message()));
                return;
            }
        }

        // Fund escrow milestone
        $table_escrow = $wpdb->prefix . 'marketplace_escrow_milestones';
        $wpdb->update(
            $table_escrow,
            array('status' => 'funded', 'funded_at' => current_time('mysql')),
            array('wc_order_id' => $order_id)
        );

        update_post_meta($order_id, '_nymia_order_status', 'in-progress');
        update_post_meta($order_id, '_nymia_payment_status', 'paid');
        update_post_meta($order_id, '_nymia_escrow_funded', 1);

        if (!empty($offer['thread_id']) && class_exists('Nymia_Marketplace_Chat')) {
            $amount_fmt = number_format((float) $offer['amount'], 2);
            $msg_body = sprintf(
                __('💳 Payment of $%s confirmed! Escrow milestone is funded and secured. Specialist has been notified.', 'nymia'),
                $amount_fmt
            );
            Nymia_Marketplace_Chat::send_message($offer['thread_id'], $client_id, $msg_body, array(), 'system');
        }

        if (class_exists('Nymia_Marketplace_Audit')) {
            Nymia_Marketplace_Audit::log($client_id, 'escrow_funded', 'order', $order_id, array('amount' => $offer['amount']));
        }

        wp_send_json_success(array(
            'message'      => __('Payment successful! Escrow funded and order is now in progress.', 'nymia'),
            'redirect_url' => home_url('/messages/?order=' . $order_id . '&payment=success'),
        ));
        return;
    }

    wp_send_json_error(array('message' => __('Order or custom offer not found.', 'nymia')));
}
add_action('wp_ajax_nymia_complete_marketplace_payment', 'nymia_ajax_complete_marketplace_payment');

/**
 * GET AUDIO CATEGORIES
 * --------------------
 * Retrieves audio categories from admin settings
 * Falls back to default categories if none are set
 * @return array List of category names
 */
function nymia_get_audio_categories() {
    // Get categories from admin settings (stored in transient)
    $categories = get_transient('nymia_product_categories');
    
    // If no categories are set in admin, use default categories
    if (!is_array($categories) || empty($categories)) {
        $categories = array(
            'Cooking',
            'Gardening',
            'Sports & Fitness',
            'Music',
            'Art & Design',
            'Technology',
            'Education',
            'Lifestyle',
            'Business',
            'Health & Wellness'
        );
        set_transient('nymia_product_categories', $categories, 30 * DAY_IN_SECONDS);
    }
    
    $categories = array_unique(array_map('sanitize_text_field', $categories));
    
    // Sort categories alphabetically
    sort($categories);
    
    return $categories;
}

/**
 * GET EBOOK CATEGORIES
 * --------------------
 * Retrieves ebook categories from admin settings
 * Falls back to default categories if none are set
 * @return array List of category names
 */
function nymia_get_ebook_categories() {
    $categories = get_transient('nymia_ebook_categories');
    
    if (!is_array($categories) || empty($categories)) {
        $categories = array(
            'Fiction',
            'Non-Fiction',
            'Business & Finance',
            'Self-Help & Personal Growth',
            'Technology & Programming',
            'Health & Wellness',
            'Education & Academic',
            'Lifestyle & Travel',
            'Children & Young Adult',
            'Art & Design'
        );
        set_transient('nymia_ebook_categories', $categories, 30 * DAY_IN_SECONDS);
    }
    
    $categories = array_unique(array_map('sanitize_text_field', $categories));
    sort($categories);
    
    return $categories;
}

/**
 * GET EBOOK LANGUAGES
 * -------------------
 * Retrieves ebook languages from admin settings with defaults
 * @return array
 */
function nymia_get_ebook_languages() {
    $languages = get_transient('nymia_ebook_languages');
    
    if (!is_array($languages) || empty($languages)) {
        $languages = array(
            'English',
            'Spanish',
            'French',
            'German',
            'Portuguese',
            'Italian',
            'Arabic',
            'Hindi',
            'Chinese',
            'Japanese'
        );
        set_transient('nymia_ebook_languages', $languages, 30 * DAY_IN_SECONDS);
    }
    
    $languages = array_unique(array_map('sanitize_text_field', $languages));
    sort($languages);
    
    return $languages;
}
/**
 * AJAX HANDLER: Add Audio Category
 * --------------------------------
 * Adds a new category via AJAX (for instant updates)
 */
function nymia_ajax_add_category() {
    // Check user permissions
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Unauthorized', 'nymia')));
        return;
    }
    
    // Verify nonce
    check_ajax_referer('nymia_category_action', 'nonce');
    
    $category_name = isset($_POST['category_name']) ? sanitize_text_field($_POST['category_name']) : '';
    
    if (empty($category_name)) {
        wp_send_json_error(array('message' => __('Category name is required', 'nymia')));
        return;
    }
    
    // Get existing categories
    $categories = get_transient('nymia_product_categories');
    if (!is_array($categories)) {
        $categories = array();
    }
    
    // Check if category already exists
    if (in_array($category_name, $categories)) {
        wp_send_json_error(array('message' => __('Category already exists', 'nymia')));
        return;
    }
    
    // Add category
    $categories[] = $category_name;
    sort($categories);
    set_transient('nymia_product_categories', $categories, 30 * DAY_IN_SECONDS);
    
    wp_send_json_success(array(
        'message' => __('Category added successfully', 'nymia'),
        'category' => $category_name,
        'categories' => $categories
    ));
}
add_action('wp_ajax_nymia_add_category', 'nymia_ajax_add_category');

/**
 * AJAX HANDLER: Delete Audio Category
 * -----------------------------------
 * Deletes a category via AJAX (for instant updates)
 */
function nymia_ajax_delete_category() {
    // Check user permissions
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Unauthorized', 'nymia')));
        return;
    }
    
    // Verify nonce
    check_ajax_referer('nymia_category_action', 'nonce');
    
    $category_name = isset($_POST['category_name']) ? sanitize_text_field($_POST['category_name']) : '';
    
    if (empty($category_name)) {
        wp_send_json_error(array('message' => __('Category name is required', 'nymia')));
        return;
    }
    
    // Get existing categories
    $categories = get_transient('nymia_product_categories');
    if (!is_array($categories)) {
        $categories = array();
    }
    
    // Remove category
    $categories = array_filter($categories, function($cat) use ($category_name) {
        return $cat !== $category_name;
    });
    $categories = array_values($categories);
    sort($categories);
    set_transient('nymia_product_categories', $categories, 30 * DAY_IN_SECONDS);
    
    wp_send_json_success(array(
        'message' => __('Category deleted successfully', 'nymia'),
        'categories' => $categories
    ));
}
add_action('wp_ajax_nymia_delete_category', 'nymia_ajax_delete_category');

/**
 * AJAX HANDLER: Add Ebook Category
 * --------------------------------
 * Adds a new ebook category via AJAX
 */
function nymia_ajax_add_ebook_category() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Unauthorized', 'nymia')));
        return;
    }
    
    check_ajax_referer('nymia_ebook_category_action', 'nonce');
    
    $category_name = isset($_POST['category_name']) ? sanitize_text_field($_POST['category_name']) : '';
    
    if (empty($category_name)) {
        wp_send_json_error(array('message' => __('Category name is required', 'nymia')));
        return;
    }
    
    $categories = get_transient('nymia_ebook_categories');
    if (!is_array($categories)) {
        $categories = array();
    }
    
    if (in_array($category_name, $categories, true)) {
        wp_send_json_error(array('message' => __('Category already exists', 'nymia')));
        return;
    }
    
    $categories[] = $category_name;
    $categories = array_unique(array_map('sanitize_text_field', $categories));
    sort($categories);
    
    set_transient('nymia_ebook_categories', $categories, 30 * DAY_IN_SECONDS);
    
    wp_send_json_success(array(
        'message' => __('Category added successfully', 'nymia'),
        'category' => $category_name,
        'categories' => $categories
    ));
}
add_action('wp_ajax_nymia_add_ebook_category', 'nymia_ajax_add_ebook_category');

/**
 * AJAX HANDLER: Delete Ebook Category
 * -----------------------------------
 * Deletes an ebook category via AJAX
 */
function nymia_ajax_delete_ebook_category() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Unauthorized', 'nymia')));
        return;
    }
    
    check_ajax_referer('nymia_ebook_category_action', 'nonce');
    
    $category_name = isset($_POST['category_name']) ? sanitize_text_field($_POST['category_name']) : '';
    
    if (empty($category_name)) {
        wp_send_json_error(array('message' => __('Category name is required', 'nymia')));
        return;
    }
    
    $categories = get_transient('nymia_ebook_categories');
    if (!is_array($categories)) {
        $categories = array();
    }
    
    $categories = array_filter($categories, function($cat) use ($category_name) {
        return $cat !== $category_name;
    });
    $categories = array_values($categories);
    $categories = array_unique(array_map('sanitize_text_field', $categories));
    sort($categories);
    
    set_transient('nymia_ebook_categories', $categories, 30 * DAY_IN_SECONDS);
    
    wp_send_json_success(array(
        'message' => __('Category deleted successfully', 'nymia'),
        'categories' => $categories
    ));
}
add_action('wp_ajax_nymia_delete_ebook_category', 'nymia_ajax_delete_ebook_category');

/**
 * AJAX HANDLER: Add Ebook Language
 */
function nymia_ajax_add_ebook_language() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Unauthorized', 'nymia')));
        return;
    }
    
    check_ajax_referer('nymia_ebook_language_action', 'nonce');
    
    $language_name = isset($_POST['language_name']) ? sanitize_text_field($_POST['language_name']) : '';
    
    if (empty($language_name)) {
        wp_send_json_error(array('message' => __('Language name is required', 'nymia')));
        return;
    }
    
    $languages = get_transient('nymia_ebook_languages');
    if (!is_array($languages)) {
        $languages = array();
    }
    
    if (in_array($language_name, $languages, true)) {
        wp_send_json_error(array('message' => __('Language already exists', 'nymia')));
        return;
    }
    
    $languages[] = $language_name;
    $languages = array_unique(array_map('sanitize_text_field', $languages));
    sort($languages);
    
    set_transient('nymia_ebook_languages', $languages, 30 * DAY_IN_SECONDS);
    
    wp_send_json_success(array(
        'message' => __('Language added successfully', 'nymia'),
        'languages' => $languages,
        'language' => $language_name
    ));
}
add_action('wp_ajax_nymia_add_ebook_language', 'nymia_ajax_add_ebook_language');

/**
 * AJAX HANDLER: Delete Ebook Language
 */
function nymia_ajax_delete_ebook_language() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Unauthorized', 'nymia')));
        return;
    }
    
    check_ajax_referer('nymia_ebook_language_action', 'nonce');
    
    $language_name = isset($_POST['language_name']) ? sanitize_text_field($_POST['language_name']) : '';
    
    if (empty($language_name)) {
        wp_send_json_error(array('message' => __('Language name is required', 'nymia')));
        return;
    }
    
    $languages = get_transient('nymia_ebook_languages');
    if (!is_array($languages)) {
        $languages = array();
    }
    
    $languages = array_filter($languages, function($lang) use ($language_name) {
        return $lang !== $language_name;
    });
    $languages = array_values($languages);
    $languages = array_unique(array_map('sanitize_text_field', $languages));
    sort($languages);
    
    set_transient('nymia_ebook_languages', $languages, 30 * DAY_IN_SECONDS);
    
    wp_send_json_success(array(
        'message' => __('Language deleted successfully', 'nymia'),
        'languages' => $languages
    ));
}
add_action('wp_ajax_nymia_delete_ebook_language', 'nymia_ajax_delete_ebook_language');

// Handle Stripe Checkout success redirect
add_action('template_redirect', function() {
    if (is_page('checkout') && isset($_GET['payment']) && $_GET['payment'] === 'success' && isset($_GET['session_id'])) {
        nymia_checkout_success_handler();
    }
});

// ==========================================
// NYMIA ENTERPRISE MARKETPLACE ARCHITECTURE
// ==========================================
require_once get_template_directory() . '/inc/marketplace/marketplace-loader.php';

/**
 * ============================================================================
 * AANUR MARKETPLACE AUDIT ENHANCEMENTS: REWRITE RULES, SEO, SCHEMA & OPTIMIZATIONS
 * ============================================================================
 */

// 1. Gig Pages Dedicated URL Rewrite Rules & Query Vars
add_action('init', function() {
    add_rewrite_rule('^services/([^/]+)/?$', 'index.php?pagename=services&gig_slug=$matches[1]', 'top');
    $theme_ver = defined('NYMIA_THEME_VERSION') ? NYMIA_THEME_VERSION : '4.3.6';
    if (get_option('aanur_rewrite_ver') !== $theme_ver) {
        flush_rewrite_rules(false);
        update_option('aanur_rewrite_ver', $theme_ver);
    }
}, 20);

add_filter('query_vars', function($vars) {
    $vars[] = 'gig_slug';
    return $vars;
});

// 2. Customizer Settings for Brand Social Icons
add_action('customize_register', function($wp_customize) {
    $wp_customize->add_section('aanur_social_section', array(
        'title'    => __('Aanur Social Media Links', 'nymia'),
        'priority' => 35,
    ));

    $socials = array(
        'aanur_social_twitter'  => 'X / Twitter URL',
        'aanur_social_linkedin' => 'LinkedIn URL',
        'aanur_social_facebook' => 'Facebook URL',
        'aanur_social_github'   => 'GitHub URL',
        'aanur_social_dribbble' => 'Dribbble URL',
    );

    foreach ($socials as $id => $label) {
        $wp_customize->add_setting($id, array(
            'default'           => '',
            'sanitize_callback' => 'esc_url_raw',
        ));
        $wp_customize->add_control($id, array(
            'label'    => __($label, 'nymia'),
            'section'  => 'aanur_social_section',
            'type'     => 'url',
        ));
    }
});

// 3. Document Title & Canonical URL Optimization
add_filter('document_title_parts', function($title_parts) {
    $site_name = get_bloginfo('name');
    if (empty($site_name) || $site_name === 'WordPress') {
        $site_name = 'Aanur';
    }

    $req_path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if (is_front_page() || is_home()) {
        $title_parts['title'] = 'Hire Vetted Web & Design Freelancers | ' . $site_name . ' Marketplace';
        $title_parts['tagline'] = '';
    } elseif ($req_path === 'help') {
        $title_parts['title'] = 'Help Center & FAQ';
    } elseif ($req_path === 'contact') {
        $title_parts['title'] = 'Contact Us & Support';
    } elseif ($req_path === 'login' || $req_path === 'page-login' || is_page(array('login', 'page-login'))) {
        $title_parts['title'] = 'Sign In or Create Account';
    } elseif ($req_path === 'verify-email' || is_page('verify-email')) {
        $title_parts['title'] = 'Verify Your Email';
    } elseif (is_page('services')) {
        $gig_slug = get_query_var('gig_slug');
        if (empty($gig_slug) && isset($_GET['gig'])) {
            $gig_slug = sanitize_title($_GET['gig']);
        }
        if ($gig_slug && class_exists('Nymia_Marketplace_Gigs')) {
            $gig = Nymia_Marketplace_Gigs::get_gig($gig_slug);
            if (!empty($gig) && is_array($gig) && !empty($gig['title'])) {
                $title_parts['title'] = wp_strip_all_tags($gig['title']);
            }
        }
    }
    return $title_parts;
});

add_filter('get_canonical_url', function($canonical_url, $post) {
    $req_path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if ($req_path === 'help') {
        return home_url('/help/');
    }
    if ($req_path === 'contact') {
        return home_url('/contact/');
    }
    if (is_page('services')) {
        $gig_slug = get_query_var('gig_slug') ?: (isset($_GET['gig']) ? sanitize_title($_GET['gig']) : '');
        if ($gig_slug && class_exists('Nymia_Marketplace_Gigs')) {
            $gig = Nymia_Marketplace_Gigs::get_gig($gig_slug);
            if (!empty($gig) && is_array($gig)) {
                return home_url('/services/' . ($gig['slug'] ?? $gig_slug) . '/');
            }
        }
        return home_url('/services/');
    }
    return $canonical_url;
}, 10, 2);

// 4. On-Page SEO Fallback, Social Tags & Robots Directives
add_filter('wp_robots', function($robots) {
    $req_path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $is_virtual_public = in_array($req_path, array('help', 'contact'), true);
    if ($is_virtual_public) {
        return $robots;
    }

    $private_slugs = array(
        'earnings', 'create', 'profile', 'messages', 'checkout', 'privacy',
        'verify-email', 'page-login', 'login', 'client-portal', 
        'rep-dashboard', 'admin-dashboard', 'single-audio', 'single-ebook', 'single-post'
    );

    $is_private = false;
    if (is_page($private_slugs) || is_404() || is_search() || is_singular(array('audio', 'ebook', 'nymia_social_post'))) {
        $is_private = true;
    }
    // Also catch custom login slug in REQUEST_URI
    if (in_array($req_path, $private_slugs, true)) {
        $is_private = true;
    }

    if ($is_private) {
        $robots = array(
            'noindex'  => true,
            'nofollow' => true,
        );
    }
    return $robots;
}, 99);

add_action('wp_head', 'aanur_marketplace_seo_meta', 1);
function aanur_marketplace_seo_meta() {
    $site_name = get_bloginfo('name');
    if (empty($site_name) || $site_name === 'WordPress') {
        $site_name = 'Aanur';
    }

    $req_path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');

    // B. Customizer Site Icon / Favicon fallback
    if (!has_site_icon()) {
        $favicon_svg = get_template_directory_uri() . '/assets/images/favicon.svg';
        if (has_custom_logo()) {
            $logo_src_icon = wp_get_attachment_image_src(get_theme_mod('custom_logo'), 'full');
            if (!empty($logo_src_icon[0])) {
                echo '<link rel="icon" href="' . esc_url($logo_src_icon[0]) . '" sizes="any" />' . "\n";
            } else {
                echo '<link rel="icon" type="image/svg+xml" href="' . esc_url($favicon_svg) . '" />' . "\n";
            }
        } else {
            echo '<link rel="icon" type="image/svg+xml" href="' . esc_url($favicon_svg) . '" />' . "\n";
            echo '<link rel="apple-touch-icon" href="' . esc_url($favicon_svg) . '" />' . "\n";
        }
    }

    // C. SEO Fallback when no third-party SEO plugin is active
    if (!defined('WPSEO_VERSION') && !class_exists('RankMath') && !defined('AIOSEO_VERSION')) {
        $site_desc = get_bloginfo('description');
        if (empty($site_desc) || stripos($site_desc, 'Just another WordPress') !== false) {
            $site_desc = 'Hire vetted freelance web developers, UI/UX designers, and Shopify experts with 3-tier pricing and 100% escrow protection on ' . $site_name . '.';
        }

        $page_title = wp_get_document_title();
        $meta_desc = $site_desc;
        $canonical_url = home_url(add_query_arg(array(), $GLOBALS['wp']->request ?? ''));
        $og_image = get_template_directory_uri() . '/assets/images/aanur-og-default.png';

        if (has_custom_logo()) {
            $logo_id = get_theme_mod('custom_logo');
            $logo_src = wp_get_attachment_image_src($logo_id, 'full');
            if (!empty($logo_src[0])) {
                $og_image = $logo_src[0];
            }
        }

        if ($req_path === 'help') {
            $canonical_url = home_url('/help/');
            $meta_desc = 'Find answers to frequently asked questions regarding escrow buyer protection, ordering gigs, revisions, and account security on ' . $site_name . '.';
        } elseif ($req_path === 'contact') {
            $canonical_url = home_url('/contact/');
            $meta_desc = 'Contact ' . $site_name . ' support for questions about orders, escrow milestones, or dispute resolution.';
        } elseif (is_front_page() || is_home()) {
            $canonical_url = home_url('/');
            $meta_desc = $site_desc;
        } elseif (is_page('services')) {
            $gig_slug = get_query_var('gig_slug') ?: (isset($_GET['gig']) ? sanitize_title($_GET['gig']) : '');
            if ($gig_slug && class_exists('Nymia_Marketplace_Gigs')) {
                $gig = Nymia_Marketplace_Gigs::get_gig($gig_slug);
                if (!empty($gig) && is_array($gig)) {
                    $page_title = wp_strip_all_tags($gig['title']) . ' | ' . $site_name;
                    if (!empty($gig['description'])) {
                        $meta_desc = wp_trim_words(wp_strip_all_tags($gig['description']), 28, '...');
                    }
                    $canonical_url = home_url('/services/' . ($gig['slug'] ?? $gig_slug) . '/');
                    if (!empty($gig['thumbnail_url'])) {
                        $og_image = $gig['thumbnail_url'];
                    }
                }
            } else {
                $canonical_url = home_url('/services/');
                $meta_desc = 'Browse vetted freelance services across WordPress, Web Development, UI/UX Design, Shopify, SEO and more on ' . $site_name . '.';
            }
        } elseif (is_singular()) {
            global $post;
            if ($post) {
                if (!empty($post->post_excerpt)) {
                    $meta_desc = wp_strip_all_tags($post->post_excerpt);
                } elseif (!empty($post->post_content)) {
                    $cleaned_content = str_ireplace('Nymia', $site_name, wp_strip_all_tags($post->post_content));
                    $meta_desc = wp_trim_words($cleaned_content, 28, '...');
                }
                if (has_post_thumbnail($post->ID)) {
                    $thumb = wp_get_attachment_image_src(get_post_thumbnail_id($post->ID), 'large');
                    if (!empty($thumb[0])) {
                        $og_image = $thumb[0];
                    }
                }
                $canonical_url = get_permalink($post->ID);
            }
        }

        // Virtual routes (!is_singular() or no queried post) do not emit WP core rel_canonical(), so emit canonical explicitly
        if ((!is_singular() || !get_queried_object_id()) && !empty($canonical_url)) {
            echo '<link rel="canonical" href="' . esc_url($canonical_url) . '" />' . "\n";
        }

        echo '<meta name="description" content="' . esc_attr($meta_desc) . '" />' . "\n";
        echo '<meta property="og:locale" content="' . esc_attr(get_locale()) . '" />' . "\n";
        echo '<meta property="og:type" content="' . (is_single() ? 'article' : 'website') . '" />' . "\n";
        echo '<meta property="og:title" content="' . esc_attr($page_title) . '" />' . "\n";
        echo '<meta property="og:description" content="' . esc_attr($meta_desc) . '" />' . "\n";
        echo '<meta property="og:url" content="' . esc_url($canonical_url) . '" />' . "\n";
        echo '<meta property="og:site_name" content="' . esc_attr($site_name) . '" />' . "\n";
        echo '<meta property="og:image" content="' . esc_url($og_image) . '" />' . "\n";
        echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
        echo '<meta name="twitter:title" content="' . esc_attr($page_title) . '" />' . "\n";
        echo '<meta name="twitter:description" content="' . esc_attr($meta_desc) . '" />' . "\n";
        echo '<meta name="twitter:image" content="' . esc_url($og_image) . '" />' . "\n";

        // JSON-LD Structured Data per public route
        if (is_front_page() || is_home()) {
            $schema = array(
                '@context' => 'https://schema.org',
                '@graph'   => array(
                    array(
                        '@type' => 'Organization',
                        '@id'   => home_url('/#organization'),
                        'name'  => $site_name,
                        'url'   => home_url('/'),
                        'logo'  => $og_image,
                        'contactPoint' => array(
                            '@type'       => 'ContactPoint',
                            'contactType' => 'customer support',
                            'email'       => (strpos((string) get_option('admin_email', ''), 'aanur') !== false ? get_option('admin_email') : 'aanursoft@gmail.com'),
                        ),
                    ),
                    array(
                        '@type' => 'WebSite',
                        '@id'   => home_url('/#website'),
                        'url'   => home_url('/'),
                        'name'  => $site_name,
                        'publisher' => array('@id' => home_url('/#organization')),
                        'potentialAction' => array(
                            '@type' => 'SearchAction',
                            'target' => home_url('/services/?q={search_term_string}'),
                            'query-input' => 'required name=search_term_string',
                        ),
                    ),
                ),
            );
            echo '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . '</script>' . "\n";
        } elseif (is_page('services') && empty(get_query_var('gig_slug')) && empty($_GET['gig'])) {
            $schema = array(
                '@context' => 'https://schema.org',
                '@graph'   => array(
                    array(
                        '@type' => 'CollectionPage',
                        'name'  => 'Services Marketplace | ' . $site_name,
                        'url'   => home_url('/services/'),
                        'description' => $meta_desc,
                    ),
                    array(
                        '@type' => 'BreadcrumbList',
                        'itemListElement' => array(
                            array('@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url('/')),
                            array('@type' => 'ListItem', 'position' => 2, 'name' => 'Services', 'item' => home_url('/services/')),
                        ),
                    ),
                ),
            );
            echo '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . '</script>' . "\n";
        } elseif ($req_path === 'help') {
            $schema = array(
                '@context' => 'https://schema.org',
                '@graph'   => array(
                    array(
                        '@type' => 'FAQPage',
                        'mainEntity' => array(
                            array(
                                '@type' => 'Question',
                                'name'  => 'How does 100% Escrow Protection work?',
                                'acceptedAnswer' => array('@type' => 'Answer', 'text' => 'When you place an order on Aanur, your payment is held securely in our dedicated escrow account. The specialist begins work immediately, but funds are only released after you inspect and approve the final delivery.'),
                            ),
                            array(
                                '@type' => 'Question',
                                'name'  => 'Can I request revisions if I am not satisfied?',
                                'acceptedAnswer' => array('@type' => 'Answer', 'text' => 'Yes! Every gig includes defined revision rounds (Basic: 2 rounds, Standard: 4 rounds, Premium: 6 rounds or unlimited). You can request changes directly through your workspace before accepting the deliverable.'),
                            ),
                            array(
                                '@type' => 'Question',
                                'name'  => 'What happens if the specialist does not deliver on time?',
                                'acceptedAnswer' => array('@type' => 'Answer', 'text' => 'All orders come with guaranteed turnaround windows. If an order passes its deadline without mutual extension, you have the option to cancel the order and receive a 100% full refund.'),
                            ),
                            array(
                                '@type' => 'Question',
                                'name'  => 'Can I get a custom quote tailored to my project?',
                                'acceptedAnswer' => array('@type' => 'Answer', 'text' => 'Absolutely. If your project requirements differ from our standard 3-tier packages, click Contact Specialist to discuss scope and receive a Custom Offer.'),
                            ),
                            array(
                                '@type' => 'Question',
                                'name'  => 'What payment methods are supported?',
                                'acceptedAnswer' => array('@type' => 'Answer', 'text' => 'We support all major credit cards, debit cards, Stripe Checkout, and verified digital wallets with 256-bit TLS encryption.'),
                            ),
                        ),
                    ),
                    array(
                        '@type' => 'BreadcrumbList',
                        'itemListElement' => array(
                            array('@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url('/')),
                            array('@type' => 'ListItem', 'position' => 2, 'name' => 'Help Center & FAQ', 'item' => home_url('/help/')),
                        ),
                    ),
                ),
            );
            echo '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . '</script>' . "\n";
        } elseif ($req_path === 'contact' || is_page('policies')) {
            $crumb_name = ($req_path === 'contact') ? 'Contact Us' : 'Policies & Terms';
            $crumb_url  = ($req_path === 'contact') ? home_url('/contact/') : home_url('/policies/');
            $schema = array(
                '@context' => 'https://schema.org',
                '@type'    => 'BreadcrumbList',
                'itemListElement' => array(
                    array('@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url('/')),
                    array('@type' => 'ListItem', 'position' => 2, 'name' => $crumb_name, 'item' => $crumb_url),
                ),
            );
            echo '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . '</script>' . "\n";
        }
    }
}

// 5. XML Sitemaps (Private exclusion + Services/Gigs/Help/Contact provider) & robots.txt
add_action('init', function() {
    if (class_exists('WP_Sitemaps_Provider') && !class_exists('Aanur_Services_Sitemap_Provider')) {
        class Aanur_Services_Sitemap_Provider extends WP_Sitemaps_Provider {
            public function __construct() {
                $this->name        = 'services';
                $this->object_type = 'services';
            }
            public function get_url_list($page_num, $object_subtype = '') {
                $urls = array();
                if ((int) $page_num === 1) {
                    if (!get_page_by_path('services')) {
                        $urls[] = array('loc' => home_url('/services/'));
                    }
                    if (!get_page_by_path('help')) {
                        $urls[] = array('loc' => home_url('/help/'));
                    }
                    if (!get_page_by_path('contact')) {
                        $urls[] = array('loc' => home_url('/contact/'));
                    }
                    if (class_exists('Nymia_Marketplace_Gigs')) {
                        $gigs = Nymia_Marketplace_Gigs::get_all_gigs();
                        foreach ($gigs as $g) {
                            $slug = $g['slug'] ?? sanitize_title($g['title'] ?? '');
                            if (!empty($slug)) {
                                $urls[] = array('loc' => home_url('/services/' . $slug . '/'));
                            }
                        }
                    }
                }
                return $urls;
            }
            public function get_max_num_pages($object_subtype = '') {
                return 1;
            }
        }
        wp_register_sitemap_provider('services', new Aanur_Services_Sitemap_Provider());
    }
}, 20);

add_filter('robots_txt', function($output, $public) {
    if ((string) $public === '0') {
        return $output;
    }
    $rules = array(
        'Allow: /services/',
        'Allow: /help/',
        'Allow: /contact/',
        'Disallow: /checkout/',
        'Disallow: /messages/',
        'Disallow: /earnings/',
        'Disallow: /profile/',
        'Disallow: /create/',
        'Disallow: /login/',
        'Disallow: /page-login/',
        'Disallow: /verify-email/',
        'Disallow: /client-portal/',
        'Disallow: /rep-dashboard/',
        'Disallow: /admin-dashboard/',
    );
    $rules_block = implode("\n", $rules);
    if (stripos($output, 'Sitemap:') !== false) {
        return preg_replace('/(Sitemap:\s*)/i', $rules_block . "\n\n$1", $output, 1);
    }
    return trim($output) . "\n" . $rules_block . "\n";
}, 20, 2);

// 5. Exclude Private Pages & Author/Users from WordPress XML Sitemaps
add_filter('wp_sitemaps_add_provider', function($provider, $name) {
    if ($name === 'users') {
        return false; // Prevent exposing /author/admin/
    }
    return $provider;
}, 10, 2);

add_filter('wp_sitemaps_posts_query_args', function($args, $post_type) {
    if ($post_type === 'page') {
        $private_slugs = array(
            'earnings', 'create', 'profile', 'messages', 'checkout', 'privacy',
            'verify-email', 'page-login', 'login', 'client-portal', 
            'rep-dashboard', 'admin-dashboard', 'single-audio', 'single-ebook', 'single-post'
        );
        $exclude_ids = array();
        foreach ($private_slugs as $slug) {
            $page = get_page_by_path($slug);
            if ($page) {
                $exclude_ids[] = $page->ID;
            }
        }
        if (!empty($exclude_ids)) {
            $existing = isset($args['post__not_in']) ? (array) $args['post__not_in'] : array();
            $args['post__not_in'] = array_merge($existing, $exclude_ids);
        }
    }
    return $args;
}, 10, 2);

// 6. Performance Optimization: Defer Non-Critical Theme JavaScript
add_filter('script_loader_tag', function($tag, $handle, $src) {
    if (is_admin()) {
        return $tag;
    }
    $defer_scripts = array(
        'nymia-script',
        'nymia-followers-script',
        'nymia-notifications-script',
        'nymia-zego-uikit'
    );
    if (in_array($handle, $defer_scripts, true)) {
        if (strpos($tag, 'defer') === false && strpos($tag, 'async') === false) {
            return str_replace(' src', ' defer src', $tag);
        }
    }
    return $tag;
}, 10, 3);

/**
 * 7. DYNAMIC URL ROUTING & REQUEST RESOLVER
 * Resolves /services/<slug>/, /login/, /help/, and /contact/ seamlessly without requiring manual permalink flush.
 */
add_action('parse_request', function($wp) {
    if (!isset($wp->request)) {
        return;
    }

    $request = trim($wp->request, '/');

    // 1. Single Gig URL: /services/<slug>/
    if (preg_match('#^services/([^/]+)$#i', $request, $matches)) {
        $candidate = sanitize_title($matches[1]);
        if (!in_array($candidate, array('page', 'feed', 'embed', 'category', 'author'), true)) {
            $wp->query_vars['pagename'] = 'services';
            $wp->query_vars['gig_slug'] = $candidate;
        }
    }

    // 2. Login URL Fallback: map /login to page-login if login page doesn't exist in DB
    if ($request === 'login') {
        if (!get_page_by_path('login') && get_page_by_path('page-login')) {
            $wp->query_vars['pagename'] = 'page-login';
        }
    }

    // 3. Dedicated Help & Contact Routes (when DB page doesn't exist yet)
    if ($request === 'help' && !get_page_by_path('help')) {
        $wp->query_vars['pagename'] = 'help';
    }
    if ($request === 'contact' && !get_page_by_path('contact')) {
        $wp->query_vars['pagename'] = 'contact';
    }
});

add_filter('redirect_canonical', function($redirect_url, $requested_url) {
    if (get_query_var('gig_slug')) {
        return false;
    }
    $req_path = trim(parse_url($requested_url, PHP_URL_PATH) ?? '', '/');
    if (preg_match('#^services/[^/]+$#i', $req_path) || in_array($req_path, array('help', 'contact'), true)) {
        return false;
    }
    return $redirect_url;
}, 10, 2);

add_filter('pre_handle_404', function($preempt, $wp_query) {
    $request_uri = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if (in_array($request_uri, array('help', 'contact'), true)) {
        $wp_query->is_404 = false;
        $wp_query->is_page = true;
        return true;
    }
    return $preempt;
}, 10, 2);

add_filter('template_include', function($template) {
    global $wp_query;
    $request_uri = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if ($request_uri === 'help') {
        $help_file = get_template_directory() . '/page-help.php';
        if (file_exists($help_file)) {
            status_header(200);
            if ($wp_query) {
                $wp_query->is_404 = false;
                $wp_query->is_page = true;
            }
            return $help_file;
        }
    }
    if ($request_uri === 'contact') {
        $contact_file = get_template_directory() . '/page-contact.php';
        if (file_exists($contact_file)) {
            status_header(200);
            if ($wp_query) {
                $wp_query->is_404 = false;
                $wp_query->is_page = true;
            }
            return $contact_file;
        }
    }
    return $template;
});




