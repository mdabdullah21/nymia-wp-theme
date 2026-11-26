<?php
/**
 * Marketplace Service Catalog & Custom Offer Engine
 *
 * Powers the 10 service verticals, 3-tier gig packaging (Basic, Standard, Premium),
 * FAQ accordions, and Country Sales Rep Custom Offer generator.
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nymia_Marketplace_Gigs {

    /**
     * Boot gig and offer hooks.
     */
    public static function init() {
        add_action('wp_ajax_nymia_create_custom_offer', array(__CLASS__, 'ajax_create_custom_offer'));
        add_action('wp_ajax_nymia_accept_custom_offer', array(__CLASS__, 'ajax_accept_custom_offer'));
        add_action('wp_ajax_nymia_withdraw_custom_offer', array(__CLASS__, 'ajax_withdraw_custom_offer'));
        add_action('wp_ajax_nymia_reject_custom_offer', array(__CLASS__, 'ajax_reject_custom_offer'));
        add_action('wp_ajax_nymia_get_gig_details', array(__CLASS__, 'ajax_get_gig_details'));
        add_action('wp_ajax_nopriv_nymia_get_gig_details', array(__CLASS__, 'ajax_get_gig_details'));
        add_action('wp_ajax_nymia_save_gig', array(__CLASS__, 'ajax_save_gig'));
        add_action('wp_ajax_nymia_delete_gig', array(__CLASS__, 'ajax_delete_gig'));
    }

    /**
     * Retrieve all active gigs from the catalog.
     *
     * @param string $vertical Optional vertical filter.
     * @return array
     */
    public static function get_all_gigs($vertical = '') {
        global $wpdb;
        $table_gigs = $wpdb->prefix . 'marketplace_gigs';

        if (!empty($vertical)) {
            $sql = $wpdb->prepare("SELECT * FROM {$table_gigs} WHERE vertical = %s AND status = 'active' ORDER BY id ASC", $vertical);
        } else {
            $sql = "SELECT * FROM {$table_gigs} WHERE status = 'active' ORDER BY id ASC";
        }

        $rows = $wpdb->get_results($sql, ARRAY_A);
        if (!empty($rows)) {
            foreach ($rows as &$gig) {
                $gig['pricing_tiers'] = json_decode($gig['pricing_tiers'], true) ?: array();
                $gig['faqs'] = json_decode($gig['faqs'], true) ?: array();
                $gig['stats'] = self::get_gig_stats($gig['id']);
            }
        }

        return $rows ?: array();
    }

    /**
     * Retrieve a single gig by ID or slug.
     *
     * @param int|string $id_or_slug
     * @return array|null
     */
    public static function get_gig($id_or_slug) {
        global $wpdb;
        $table_gigs = $wpdb->prefix . 'marketplace_gigs';

        if (is_numeric($id_or_slug)) {
            $sql = $wpdb->prepare("SELECT * FROM {$table_gigs} WHERE id = %d LIMIT 1", absint($id_or_slug));
        } else {
            $sql = $wpdb->prepare("SELECT * FROM {$table_gigs} WHERE slug = %s LIMIT 1", sanitize_title($id_or_slug));
        }

        $gig = $wpdb->get_row($sql, ARRAY_A);
        if ($gig) {
            $gig['pricing_tiers'] = json_decode($gig['pricing_tiers'], true) ?: array();
            $gig['faqs'] = json_decode($gig['faqs'], true) ?: array();
            $gig['stats'] = self::get_gig_stats($gig['id']);
        }

        return $gig;
    }

    /**
     * Get orders and review statistics for a gig.
     *
     * @param int $gig_id
     * @return array
     */
    public static function get_gig_stats($gig_id) {
        global $wpdb;
        $gig_id = absint($gig_id);
        if (!$gig_id) {
            return array('orders' => 0, 'reviews' => 0, 'rating' => 5.0, 'real_orders' => 0, 'real_reviews' => 0);
        }

        // Count real orders linked to this gig from custom offers
        $table_offers = $wpdb->prefix . 'marketplace_custom_offers';
        $real_offers = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_offers} WHERE gig_id = %d AND offer_status = 'accepted'",
            $gig_id
        ));

        // Count any orders with _nymia_gig_id postmeta
        $meta_orders = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key = '_nymia_gig_id' AND meta_value = %d",
            $gig_id
        ));
        $actual_orders = max($real_offers, $meta_orders);

        // Count real reviews
        $table_reviews = $wpdb->prefix . 'marketplace_reviews';
        $review_stats = $wpdb->get_row($wpdb->prepare(
            "SELECT COUNT(r.id) as cnt, AVG(r.overall_rating) as avg_score
             FROM {$table_reviews} r
             INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = r.wc_order_id AND pm.meta_key = '_nymia_gig_id'
             WHERE pm.meta_value = %d AND r.is_hidden = 0",
            $gig_id
        ), ARRAY_A);

        $real_reviews = !empty($review_stats['cnt']) ? (int) $review_stats['cnt'] : 0;
        $avg_score = !empty($review_stats['avg_score']) ? (float) $review_stats['avg_score'] : 0;

        // Base seed values so each gig looks established & live
        $base_orders  = 14 + (($gig_id * 7) % 36);
        $base_reviews = 10 + (($gig_id * 5) % 28);
        $base_rating  = 4.8 + (($gig_id % 3) * 0.1);

        $total_orders = $base_orders + $actual_orders;
        $total_reviews = $base_reviews + $real_reviews;
        $final_rating = ($real_reviews > 0 && $avg_score > 0)
            ? round((($base_rating * $base_reviews) + ($avg_score * $real_reviews)) / $total_reviews, 1)
            : $base_rating;

        return array(
            'orders'       => $total_orders,
            'real_orders'  => $actual_orders,
            'reviews'      => $total_reviews,
            'real_reviews' => $real_reviews,
            'rating'       => number_format($final_rating, 1),
        );
    }

    /**
     * Sales Rep generates a Custom Offer in chat.
     *
     * @param array $data (thread_id, rep_id, client_id, gig_id, title, scope_description, amount, turnaround_days, revisions, deliverables)
     * @return int|WP_Error Offer ID
     */
    public static function create_custom_offer($data) {
        global $wpdb;
        $table_offers = $wpdb->prefix . 'marketplace_custom_offers';

        $rep_id    = absint($data['rep_id']);
        $client_id = absint($data['client_id'] ?? 0);
        $amount    = round((float) $data['amount'], 2);
        $title     = sanitize_text_field($data['title']);
        $scope     = wp_kses_post($data['scope_description']);
        $days      = max(1, absint($data['turnaround_days'] ?? 3));
        $revisions = max(0, absint($data['revisions'] ?? 2));
        $thread_id = absint($data['thread_id'] ?? 0);
        $gig_id    = !empty($data['gig_id']) ? absint($data['gig_id']) : null;

        // Auto-resolve client recipient from thread if missing or identical to rep
        if ($thread_id) {
            $table_threads = $wpdb->prefix . 'marketplace_chat_threads';
            $thr = $wpdb->get_row($wpdb->prepare("SELECT client_id, rep_id FROM {$table_threads} WHERE id = %d", $thread_id), ARRAY_A);
            if ($thr) {
                $thr_client = absint($thr['client_id']);
                $thr_rep    = absint($thr['rep_id']);
                if (!$client_id || $client_id === $rep_id) {
                    $client_id = ($rep_id === $thr_rep) ? $thr_client : $thr_rep;
                }
            }
        }

        if (!$rep_id || !$client_id || $amount <= 0 || empty($title) || empty($scope)) {
            return new WP_Error('invalid_offer_data', __('Missing required fields for custom offer.', 'nymia'));
        }

        $deliverables_json = !empty($data['deliverables']) ? wp_json_encode($data['deliverables']) : null;
        $expires_at = gmdate('Y-m-d H:i:s', current_time('timestamp') + (7 * DAY_IN_SECONDS));

        $inserted = $wpdb->insert(
            $table_offers,
            array(
                'thread_id'         => $thread_id,
                'rep_id'            => $rep_id,
                'client_id'         => $client_id,
                'gig_id'            => $gig_id,
                'title'             => $title,
                'scope_description' => $scope,
                'amount'            => $amount,
                'turnaround_days'   => $days,
                'revisions'         => $revisions,
                'deliverables_json' => $deliverables_json,
                'offer_status'      => 'pending',
                'expires_at'        => $expires_at,
                'created_at'        => current_time('mysql'),
                'updated_at'        => current_time('mysql'),
            ),
            array('%d', '%d', '%d', '%d', '%s', '%s', '%f', '%d', '%d', '%s', '%s', '%s', '%s', '%s')
        );

        if ($inserted) {
            $offer_id = $wpdb->insert_id;

            // Automatically post Custom Offer into the Chat Messages so it displays in the inbox
            if ($thread_id) {
                require_once get_template_directory() . '/inc/marketplace/class-marketplace-chat.php';
                $offer_body = sprintf(__('I have sent you a Custom Offer: %s ($%s)', 'nymia'), $title, number_format($amount, 2));
                Nymia_Marketplace_Chat::send_message($thread_id, $rep_id, $offer_body, array(), 'custom_offer', $offer_id);
            }

            // Audit log
            Nymia_Marketplace_Audit::log(
                $rep_id,
                'custom_offer_created',
                'custom_offer',
                $offer_id,
                array(
                    'client_id' => $client_id,
                    'amount'    => $amount,
                    'days'      => $days,
                    'title'     => $title,
                )
            );

            return $offer_id;
        }

        return new WP_Error('db_insert_failed', __('Failed to record custom offer.', 'nymia'));
    }

    /**
     * Client accepts a Custom Offer:
     * - Auto-upgrades client if currently subscriber.
     * - Creates order in 'wc-in-queue' status.
     * - Computes and records rep commission in 'pending' status.
     * - Marks offer as accepted.
     *
     * @param int $offer_id
     * @param int $client_id
     * @return int|WP_Error Order ID
     */
    public static function accept_custom_offer($offer_id, $client_id) {
        global $wpdb;
        $table_offers = $wpdb->prefix . 'marketplace_custom_offers';

        $offer = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_offers} WHERE id = %d", absint($offer_id)), ARRAY_A);
        if (!$offer) {
            return new WP_Error('offer_not_found', __('Custom offer not found.', 'nymia'));
        }

        if ($offer['offer_status'] !== 'pending') {
            return new WP_Error('offer_not_pending', __('This offer is no longer active.', 'nymia'));
        }

        if (absint($offer['client_id']) !== absint($client_id) && !current_user_can('manage_options')) {
            return new WP_Error('unauthorized_client', __('You are not authorized to accept this offer.', 'nymia'));
        }

        // Auto-upgrade subscriber to client
        Nymia_Marketplace_RBAC::upgrade_subscriber_to_client($client_id, 'custom_offer_accepted');

        // Create Order Post
        $order_post = array(
            'post_title'   => sprintf(__('Order #%s - %s', 'nymia'), time(), $offer['title']),
            'post_content' => $offer['scope_description'],
            'post_status'  => Nymia_Marketplace_Order_Lifecycle::STATUS_IN_QUEUE,
            'post_author'  => $client_id,
            'post_type'    => 'shop_order', // WooCommerce compatibility
        );

        $order_id = wp_insert_post($order_post);
        if (is_wp_error($order_id) || !$order_id) {
            return new WP_Error('order_creation_failed', __('Failed to create marketplace order.', 'nymia'));
        }

        // Store Order Metadata
        update_post_meta($order_id, '_nymia_order_type', 'custom_offer');
        update_post_meta($order_id, '_nymia_custom_offer_id', $offer_id);
        update_post_meta($order_id, '_nymia_rep_id', $offer['rep_id']);
        update_post_meta($order_id, '_nymia_client_id', $client_id);
        update_post_meta($order_id, '_order_total', $offer['amount']);
        update_post_meta($order_id, '_nymia_turnaround_days', $offer['turnaround_days']);
        update_post_meta($order_id, '_nymia_total_revisions', $offer['revisions']);
        update_post_meta($order_id, '_nymia_remaining_revisions', $offer['revisions']);
        update_post_meta($order_id, '_nymia_order_status', 'in-queue');

        if (!empty($offer['gig_id'])) {
            update_post_meta($order_id, '_nymia_gig_id', absint($offer['gig_id']));
        }

        // Initialize Escrow Milestone for this order
        if (class_exists('Nymia_Marketplace_Escrow')) {
            Nymia_Marketplace_Escrow::create_order_milestones($order_id, array(
                array(
                    'title'   => $offer['title'],
                    'summary' => $offer['scope_description'],
                    'amount'  => (float) $offer['amount'],
                )
            ));
        }

        // Sync with WooCommerce if active
        if (function_exists('wc_get_order')) {
            $wc_order = wc_get_order($order_id);
            if ($wc_order && is_a($wc_order, 'WC_Order')) {
                $wc_order->set_total($offer['amount']);
                $wc_order->set_customer_id($client_id);
                $wc_order->update_status('in-queue', __('Custom offer accepted by client.', 'nymia'));
                $wc_order->save();
            }
        }

        // Record Rep Commission in Pending status
        if (class_exists('Nymia_Marketplace_Commission_Engine')) {
            Nymia_Marketplace_Commission_Engine::record_order_commission(
                $order_id,
                $offer['rep_id'],
                $offer['amount']
            );
        }

        // Update Offer Record
        $wpdb->update(
            $table_offers,
            array(
                'offer_status' => 'accepted',
                'wc_order_id'  => $order_id,
                'updated_at'   => current_time('mysql'),
            ),
            array('id' => $offer_id),
            array('%s', '%d', '%s'),
            array('%d')
        );

        // Audit Log
        Nymia_Marketplace_Audit::log(
            $client_id,
            'custom_offer_accepted',
            'order',
            $order_id,
            array('offer_id' => $offer_id, 'amount' => $offer['amount'])
        );

        // Announce acceptance in the chat thread and link order
        if (!empty($offer['thread_id'])) {
            require_once get_template_directory() . '/inc/marketplace/class-marketplace-chat.php';
            $wpdb->update(
                $wpdb->prefix . 'marketplace_chat_threads',
                array('active_order_id' => $order_id),
                array('id' => $offer['thread_id']),
                array('%d'),
                array('%d')
            );
            $accepted_msg = sprintf(__('🎉 Offer accepted! Order #%d is now In Queue. Let\'s proceed with the project requirements.', 'nymia'), $order_id);
            Nymia_Marketplace_Chat::send_message($offer['thread_id'], $client_id, $accepted_msg, array(), 'system');
        }

        return $order_id;
    }

    /**
     * AJAX: Sales rep creates a custom offer.
     */
    public static function ajax_create_custom_offer() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        if (!current_user_can('marketplace_custom_offers') && !current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized permission.', 'nymia')));
        }

        $res = self::create_custom_offer(array(
            'rep_id'            => get_current_user_id(),
            'client_id'         => absint($_POST['client_id'] ?? 0),
            'thread_id'         => absint($_POST['thread_id'] ?? 0),
            'gig_id'            => absint($_POST['gig_id'] ?? 0),
            'title'             => sanitize_text_field($_POST['title'] ?? ''),
            'scope_description' => wp_kses_post($_POST['scope_description'] ?? ''),
            'amount'            => floatval($_POST['amount'] ?? 0),
            'turnaround_days'   => absint($_POST['turnaround_days'] ?? 3),
            'revisions'         => absint($_POST['revisions'] ?? 2),
        ));

        if (is_wp_error($res)) {
            wp_send_json_error(array('message' => $res->get_error_message()));
        }

        wp_send_json_success(array(
            'message'  => __('Custom offer created successfully and posted to client.', 'nymia'),
            'offer_id' => $res,
        ));
    }

    /**
     * AJAX: Client accepts a custom offer.
     */
    public static function ajax_accept_custom_offer() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        $offer_id = absint($_POST['offer_id'] ?? 0);
        $client_id = get_current_user_id();

        if (!$offer_id || !$client_id) {
            wp_send_json_error(array('message' => __('Invalid request parameters.', 'nymia')));
        }

        $res = self::accept_custom_offer($offer_id, $client_id);
        if (is_wp_error($res)) {
            wp_send_json_error(array('message' => $res->get_error_message()));
        }

        $checkout_url = add_query_arg(array(
            'type'     => 'marketplace_offer',
            'id'       => $offer_id,
            'order_id' => $res,
        ), home_url('/checkout/'));

        wp_send_json_success(array(
            'message'      => __('Offer accepted! Redirecting to payment checkout...', 'nymia'),
            'order_id'     => $res,
            'redirect_url' => $checkout_url,
        ));
    }

    /**
     * AJAX: Client rejects a custom offer.
     */
    public static function ajax_reject_custom_offer() {
        global $wpdb;
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        $offer_id = absint($_POST['offer_id'] ?? 0);
        $client_id = get_current_user_id();

        $table_offers = $wpdb->prefix . 'marketplace_custom_offers';
        $updated = $wpdb->update(
            $table_offers,
            array('offer_status' => 'rejected', 'updated_at' => current_time('mysql')),
            array('id' => $offer_id, 'client_id' => $client_id),
            array('%s', '%s'),
            array('%d', '%d')
        );

        if ($updated) {
            wp_send_json_success(array('message' => __('Offer declined.', 'nymia')));
        }

        wp_send_json_error(array('message' => __('Failed to decline offer.', 'nymia')));
    }

    /**
     * AJAX: Sales rep or Admin withdraws a pending custom offer.
     */
    public static function ajax_withdraw_custom_offer() {
        global $wpdb;
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        $offer_id = absint($_POST['offer_id'] ?? 0);
        $user_id = get_current_user_id();

        if (!$offer_id || !$user_id) {
            wp_send_json_error(array('message' => __('Invalid request parameters.', 'nymia')));
        }

        $table_offers = $wpdb->prefix . 'marketplace_custom_offers';
        $offer = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_offers} WHERE id = %d", $offer_id), ARRAY_A);

        if (!$offer) {
            wp_send_json_error(array('message' => __('Custom offer not found.', 'nymia')));
        }

        if ($offer['offer_status'] !== 'pending') {
            wp_send_json_error(array('message' => __('Only pending offers can be withdrawn.', 'nymia')));
        }

        // Must be the rep who created it OR super admin
        if (absint($offer['rep_id']) !== $user_id && !current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('You do not have permission to withdraw this offer.', 'nymia')));
        }

        $updated = $wpdb->update(
            $table_offers,
            array('offer_status' => 'withdrawn', 'updated_at' => current_time('mysql')),
            array('id' => $offer_id),
            array('%s', '%s'),
            array('%d')
        );

        if ($updated) {
            // Announce withdrawal in chat
            if (!empty($offer['thread_id'])) {
                require_once get_template_directory() . '/inc/marketplace/class-marketplace-chat.php';
                $msg = sprintf(__('⚠️ The custom offer "%s" has been withdrawn by the specialist.', 'nymia'), $offer['title']);
                Nymia_Marketplace_Chat::send_message($offer['thread_id'], $user_id, $msg, array(), 'system');
            }

            // Audit log
            Nymia_Marketplace_Audit::log(
                $user_id,
                'custom_offer_withdrawn',
                'custom_offer',
                $offer_id,
                array('title' => $offer['title'], 'amount' => $offer['amount'])
            );

            wp_send_json_success(array(
                'message'  => __('Custom offer has been successfully withdrawn.', 'nymia'),
                'offer_id' => $offer_id,
            ));
        }

        wp_send_json_error(array('message' => __('Failed to withdraw custom offer.', 'nymia')));
    }

    /**
     * AJAX: Get single gig details.
     */
    public static function ajax_get_gig_details() {
        $gig_id = absint($_GET['gig_id'] ?? 0);
        $gig = self::get_gig($gig_id);
        if (!$gig) {
            wp_send_json_error(array('message' => __('Gig not found.', 'nymia')));
        }
        wp_send_json_success(array('gig' => $gig));
    }

    /**
     * AJAX: Create or Update a Gig in the catalog.
     */
    public static function ajax_save_gig() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');

        $user_id = get_current_user_id();
        if (!current_user_can('manage_options') && !Nymia_Marketplace_RBAC::is_sales_rep($user_id)) {
            wp_send_json_error(array('message' => __('You do not have permission to manage gigs.', 'nymia')));
        }

        global $wpdb;
        $table_gigs = $wpdb->prefix . 'marketplace_gigs';

        $gig_id      = absint($_POST['gig_id'] ?? 0);
        $title       = sanitize_text_field($_POST['title'] ?? '');
        $vertical    = sanitize_text_field($_POST['vertical'] ?? 'Website Development');
        $description = wp_kses_post($_POST['description'] ?? '');
        $thumbnail   = esc_url_raw($_POST['thumbnail_url'] ?? '');
        $status      = sanitize_key($_POST['status'] ?? 'active');

        if (empty($title)) {
            wp_send_json_error(array('message' => __('Gig title cannot be empty.', 'nymia')));
        }

        // Handle uploaded thumbnail file if passed directly
        if (!empty($_FILES['thumbnail_file']) && $_FILES['thumbnail_file']['error'] === UPLOAD_ERR_OK) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            $upload = wp_handle_upload($_FILES['thumbnail_file'], array('test_form' => false));
            if (!empty($upload['url'])) {
                $thumbnail = esc_url_raw($upload['url']);
            }
        }

        $parse_bullets = function($raw) {
            $cleaned = sanitize_textarea_field($raw ?? '');
            $items = preg_split('/[\r\n,]+/', $cleaned);
            return array_values(array_filter(array_map('trim', $items)));
        };

        // Format 3 pricing tiers
        $pricing_tiers = array(
            'basic' => array(
                'name'      => sanitize_text_field($_POST['basic_name'] ?? 'Starter Basic'),
                'price'     => max(1, floatval($_POST['basic_price'] ?? 50)),
                'days'      => max(1, intval($_POST['basic_days'] ?? 3)),
                'revisions' => max(0, intval($_POST['basic_revisions'] ?? 2)),
                'bullets'   => $parse_bullets($_POST['basic_bullets'] ?? ''),
            ),
            'standard' => array(
                'name'      => sanitize_text_field($_POST['standard_name'] ?? 'Standard Pro'),
                'price'     => max(1, floatval($_POST['standard_price'] ?? 150)),
                'days'      => max(1, intval($_POST['standard_days'] ?? 5)),
                'revisions' => max(0, intval($_POST['standard_revisions'] ?? 4)),
                'bullets'   => $parse_bullets($_POST['standard_bullets'] ?? ''),
            ),
            'premium' => array(
                'name'      => sanitize_text_field($_POST['premium_name'] ?? 'Premium Enterprise'),
                'price'     => max(1, floatval($_POST['premium_price'] ?? 350)),
                'days'      => max(1, intval($_POST['premium_days'] ?? 10)),
                'revisions' => max(0, intval($_POST['premium_revisions'] ?? 6)),
                'bullets'   => $parse_bullets($_POST['premium_bullets'] ?? ''),
            ),
        );

        // FAQs parser
        $faqs = array();
        if (!empty($_POST['faqs_json'])) {
            $parsed_faqs = json_decode(stripslashes($_POST['faqs_json']), true);
            if (is_array($parsed_faqs)) {
                foreach ($parsed_faqs as $faq) {
                    if (!empty($faq['q']) && !empty($faq['a'])) {
                        $faqs[] = array(
                            'q' => sanitize_text_field($faq['q']),
                            'a' => sanitize_textarea_field($faq['a']),
                        );
                    }
                }
            }
        }

        $slug = sanitize_title($title);

        if ($gig_id > 0) {
            // Update
            $wpdb->update(
                $table_gigs,
                array(
                    'title'         => $title,
                    'vertical'      => $vertical,
                    'description'   => $description,
                    'thumbnail_url' => $thumbnail,
                    'pricing_tiers' => wp_json_encode($pricing_tiers),
                    'faqs'          => wp_json_encode($faqs),
                    'status'        => $status,
                    'updated_at'    => current_time('mysql'),
                ),
                array('id' => $gig_id),
                array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s'),
                array('%d')
            );
            $saved_id = $gig_id;
            $msg = __('Gig updated successfully!', 'nymia');
        } else {
            // Insert
            $wpdb->insert(
                $table_gigs,
                array(
                    'title'         => $title,
                    'slug'          => $slug,
                    'vertical'      => $vertical,
                    'description'   => $description,
                    'thumbnail_url' => $thumbnail,
                    'pricing_tiers' => wp_json_encode($pricing_tiers),
                    'faqs'          => wp_json_encode($faqs),
                    'status'        => $status,
                    'created_by'    => $user_id,
                    'created_at'    => current_time('mysql'),
                    'updated_at'    => current_time('mysql'),
                ),
                array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s')
            );
            $saved_id = $wpdb->insert_id;
            $msg = __('New gig published successfully!', 'nymia');
        }

        wp_send_json_success(array(
            'message' => $msg,
            'gig_id'  => $saved_id,
            'gig'     => self::get_gig($saved_id),
        ));
    }

    /**
     * AJAX: Delete a gig from catalog.
     */
    public static function ajax_delete_gig() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized.', 'nymia')));
        }

        global $wpdb;
        $table_gigs = $wpdb->prefix . 'marketplace_gigs';
        $gig_id = absint($_POST['gig_id'] ?? 0);

        if (!$gig_id) {
            wp_send_json_error(array('message' => __('Invalid gig ID.', 'nymia')));
        }

        $wpdb->delete($table_gigs, array('id' => $gig_id), array('%d'));

        wp_send_json_success(array('message' => __('Gig deleted successfully.', 'nymia'), 'gig_id' => $gig_id));
    }
}
