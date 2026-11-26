<?php
/**
 * Marketplace Anti-Bias Qualitative Review Engine
 *
 * Implements:
 * - 10-day post-completion review window
 * - Overall 0–5 star rating + 3 structured sub-ratings:
 *     1. Service as Described (1–5)
 *     2. Communication (1–5)
 *     3. Recommendation (1–5)
 * - Guided written public feedback + private buyer feedback
 * - Seller Public Reply capability
 * - Internal Seller Success Score (0–100) & Levels: New -> Level 1 -> Level 2 -> Top Rated
 * - Retaliatory cancellation review shielding
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nymia_Marketplace_Reviews {

    /**
     * Boot review hooks.
     */
    public static function init() {
        add_action('wp_ajax_nymia_submit_order_review', array(__CLASS__, 'ajax_submit_review'));
        add_action('wp_ajax_nymia_submit_seller_reply', array(__CLASS__, 'ajax_submit_seller_reply'));
        add_action('wp_ajax_nymia_get_rep_reviews', array(__CLASS__, 'ajax_get_rep_reviews'));
        add_action('wp_ajax_nopriv_nymia_get_rep_reviews', array(__CLASS__, 'ajax_get_rep_reviews'));
        add_action('wp_ajax_nymia_get_trust_metrics', array(__CLASS__, 'ajax_get_trust_metrics'));
        add_action('wp_ajax_nopriv_nymia_get_trust_metrics', array(__CLASS__, 'ajax_get_trust_metrics'));
        add_action('wp_ajax_nymia_import_review', array(__CLASS__, 'ajax_import_review'));
        add_action('wp_ajax_nymia_delete_review', array(__CLASS__, 'ajax_delete_review'));
        add_action('wp_ajax_nymia_upload_proof_screenshot', array(__CLASS__, 'ajax_upload_proof_screenshot'));
        add_action('wp_ajax_nymia_toggle_review_featured', array(__CLASS__, 'ajax_toggle_review_featured'));
        add_action('rest_api_init', array(__CLASS__, 'register_rest_routes'));
        add_action('template_redirect', array(__CLASS__, 'handle_embed_template'));
    }

    /**
     * Submit an order review.
     * Enforces 10-day window and shields against ungrounded cancellation reviews.
     *
     * @param int   $order_id
     * @param int   $client_id
     * @param array $data (overall, described, comm, rec, public_review, private_feedback)
     * @return int|WP_Error Review ID
     */
    public static function submit_review($order_id, $client_id, $data) {
        global $wpdb;
        $table_reviews = $wpdb->prefix . 'marketplace_reviews';
        $order_id = absint($order_id);
        $client_id = absint($client_id);

        $order_client_id = (int) get_post_meta($order_id, '_nymia_client_id', true);
        $rep_id          = (int) get_post_meta($order_id, '_nymia_rep_id', true);

        if ($client_id !== $order_client_id && !current_user_can('manage_options')) {
            return new WP_Error('unauthorized_client', __('Only the client of this order can submit a review.', 'nymia'));
        }

        // Check if already reviewed
        $existing = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table_reviews} WHERE wc_order_id = %d", $order_id));
        if ($existing) {
            return new WP_Error('already_reviewed', __('A review has already been submitted for this order.', 'nymia'));
        }

        // Check 10-day review expiration window
        $expires_at = (int) get_post_meta($order_id, '_nymia_review_expires_at', true);
        if ($expires_at > 0 && current_time('timestamp') > $expires_at) {
            return new WP_Error('review_window_expired', __('The 10-day post-completion review window has closed.', 'nymia'));
        }

        // Cancellation Review Shielding:
        // If order was cancelled, check that delivery was >24h late, seller was unresponsive >24h, or cancelled after delivery
        $order_status = Nymia_Marketplace_Order_Lifecycle::get_order_status($order_id);
        if ($order_status === Nymia_Marketplace_Order_Lifecycle::STATUS_CANCELLED || $order_status === 'cancelled') {
            $is_cancellation_eligible = (bool) get_post_meta($order_id, '_nymia_cancellation_review_permitted', true);
            $deadline = (int) get_post_meta($order_id, '_nymia_deadline_timestamp', true);
            $was_overdue = ($deadline > 0 && (current_time('timestamp') - $deadline) > DAY_IN_SECONDS);

            if (!$is_cancellation_eligible && !$was_overdue) {
                return new WP_Error(
                    'cancellation_review_ineligible',
                    __('Reviews on cancelled orders are only permitted if delivery was >24h overdue or seller was unresponsive.', 'nymia')
                );
            }
        }

        // Sub-ratings (1-5)
        $described = max(1, min(5, absint($data['rating_described'] ?? 5)));
        $comm      = max(1, min(5, absint($data['rating_communication'] ?? 5)));
        $rec       = max(1, min(5, absint($data['rating_recommendation'] ?? 5)));

        // Overall rating (calculated average or direct)
        $overall = round(($described + $comm + $rec) / 3.0, 1);
        if (!empty($data['overall_rating'])) {
            $overall = max(1.0, min(5.0, round((float) $data['overall_rating'], 1)));
        }

        $public_text = wp_kses_post($data['public_review'] ?? '');
        $private_text = sanitize_textarea_field($data['private_feedback'] ?? '');

        if (empty($public_text)) {
            return new WP_Error('empty_review', __('Please provide written public feedback.', 'nymia'));
        }

        $gig_id = (int) get_post_meta($order_id, '_nymia_gig_id', true);

        $inserted = $wpdb->insert(
            $table_reviews,
            array(
                'wc_order_id'                 => $order_id,
                'order_id'                    => $order_id,
                'client_id'                   => $client_id,
                'rep_id'                      => $rep_id,
                'sales_rep_id'                => $rep_id,
                'gig_id'                      => $gig_id,
                'overall_rating'              => $overall,
                'rating'                      => $overall,
                'service_described_rating'    => $described,
                'communication_rating'        => $comm,
                'recommendation_rating'       => $rec,
                'public_review'               => $public_text,
                'review_text'                 => $public_text,
                'private_feedback'            => $private_text,
                'created_at'                  => current_time('mysql'),
            ),
            array('%d', '%d', '%d', '%d', '%d', '%d', '%f', '%f', '%d', '%d', '%d', '%s', '%s', '%s', '%s')
        );

        // Also duplicate to wp_nymia_reviews if distinct table
        $table_nymia_reviews = $wpdb->prefix . 'nymia_reviews';
        if ($table_nymia_reviews !== $table_reviews) {
            $wpdb->insert(
                $table_nymia_reviews,
                array(
                    'order_id'     => $order_id,
                    'client_id'    => $client_id,
                    'sales_rep_id' => $rep_id,
                    'gig_id'       => $gig_id,
                    'rating'       => $overall,
                    'review_text'  => $public_text,
                    'created_at'   => current_time('mysql'),
                ),
                array('%d', '%d', '%d', '%d', '%f', '%s', '%s')
            );
        }

        if ($inserted) {
            $review_id = $wpdb->insert_id;
            update_post_meta($order_id, '_nymia_reviewed', 1);
            update_post_meta($order_id, '_nymia_review_id', $review_id);

            // Re-calculate seller internal Success Score and Level
            self::recalculate_rep_success_score($rep_id);

            // Audit log
            Nymia_Marketplace_Audit::log(
                $client_id,
                'order_review_submitted',
                'review',
                $review_id,
                array(
                    'order_id' => $order_id,
                    'rep_id'   => $rep_id,
                    'overall'  => $overall,
                )
            );

            return $review_id;
        }

        return new WP_Error('db_insert_failed', __('Failed to record review.', 'nymia'));
    }

    /**
     * Seller posts a public response to a client review.
     *
     * @param int    $review_id
     * @param int    $seller_id
     * @param string $reply_text
     * @return bool|WP_Error
     */
    public static function submit_seller_reply($review_id, $seller_id, $reply_text) {
        global $wpdb;
        $table_reviews = $wpdb->prefix . 'marketplace_reviews';

        $review = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_reviews} WHERE id = %d", absint($review_id)), ARRAY_A);
        if (!$review) {
            return new WP_Error('review_not_found', __('Review not found.', 'nymia'));
        }

        if (absint($review['rep_id']) !== absint($seller_id) && !current_user_can('manage_options')) {
            return new WP_Error('unauthorized_seller', __('Only the assigned representative can post a reply.', 'nymia'));
        }

        $clean_reply = sanitize_textarea_field($reply_text);
        if (empty($clean_reply)) {
            return new WP_Error('empty_reply', __('Reply text cannot be empty.', 'nymia'));
        }

        $updated = $wpdb->update(
            $table_reviews,
            array('seller_public_reply' => $clean_reply),
            array('id' => $review_id),
            array('%s'),
            array('%d')
        );

        if ($updated) {
            Nymia_Marketplace_Audit::log(
                $seller_id,
                'seller_public_reply_submitted',
                'review',
                $review_id,
                array('excerpt' => substr($clean_reply, 0, 60))
            );
            return true;
        }

        return new WP_Error('db_update_failed', __('Failed to save reply.', 'nymia'));
    }

    /**
     * Recalculate Rep Success Score (0-100) and Seller Level:
     * Levels: 'New', 'Level 1', 'Level 2', 'Top Rated'
     *
     * @param int $rep_id
     * @return array
     */
    public static function recalculate_rep_success_score($rep_id) {
        global $wpdb;
        $table_reviews = $wpdb->prefix . 'marketplace_reviews';
        $table_posts = $wpdb->posts;
        $clean_rep_id = absint($rep_id);

        // Fetch all non-hidden reviews
        $reviews = $wpdb->get_results($wpdb->prepare("
            SELECT overall_rating, service_described_rating, communication_rating, recommendation_rating
            FROM {$table_reviews}
            WHERE rep_id = %d AND is_hidden = 0
        ", $clean_rep_id), ARRAY_A);

        $completed_orders = (int) $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(p.ID) FROM {$table_posts} p
            INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_nymia_rep_id' AND pm.meta_value = %d
            WHERE p.post_type = 'shop_order' AND p.post_status IN ('wc-completed', 'completed')
        ", $clean_rep_id));

        $count = count($reviews);
        $avg_overall = 5.0;
        $success_score = 100;

        if ($count > 0) {
            $sum = 0.0;
            foreach ($reviews as $r) {
                $sum += (float) $r['overall_rating'];
            }
            $avg_overall = round($sum / $count, 2);
            // Success Score formula: (avg_rating / 5.0) * 100
            $success_score = min(100, round(($avg_overall / 5.0) * 100));
        }

        // Seller Level Matrix
        $level = 'New';
        if ($completed_orders >= 50 && $avg_overall >= 4.8) {
            $level = 'Top Rated';
        } elseif ($completed_orders >= 20 && $avg_overall >= 4.6) {
            $level = 'Level 2';
        } elseif ($completed_orders >= 5 && $avg_overall >= 4.4) {
            $level = 'Level 1';
        }

        update_user_meta($clean_rep_id, '_nymia_seller_level', $level);
        update_user_meta($clean_rep_id, '_nymia_success_score', $success_score);
        update_user_meta($clean_rep_id, '_nymia_avg_rating', $avg_overall);
        update_user_meta($clean_rep_id, '_nymia_reviews_count', $count);

        return array(
            'level'            => $level,
            'success_score'    => $success_score,
            'avg_rating'       => $avg_overall,
            'reviews_count'    => $count,
            'completed_orders' => $completed_orders,
        );
    }

    /**
     * Get review history for a representative.
     *
     * @param int $rep_id
     * @param int $limit
     * @return array
     */
    public static function get_rep_reviews($rep_id, $limit = 20) {
        global $wpdb;
        $table_reviews = $wpdb->prefix . 'marketplace_reviews';
        $table_users = $wpdb->users;

        $rows = $wpdb->get_results($wpdb->prepare("
            SELECT r.*, u.display_name as client_name
            FROM {$table_reviews} r
            INNER JOIN {$table_users} u ON u.ID = r.client_id
            WHERE r.rep_id = %d AND r.is_hidden = 0
            ORDER BY r.id DESC
            LIMIT %d
        ", absint($rep_id), absint($limit)), ARRAY_A);

        return $rows ?: array();
    }

    /**
     * AJAX: Client submits review.
     */
    public static function ajax_submit_review() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        $order_id = absint($_POST['order_id'] ?? 0);
        $client_id = get_current_user_id();

        if (!$order_id || !$client_id) {
            wp_send_json_error(array('message' => __('Invalid review submission parameters.', 'nymia')));
        }

        $res = self::submit_review($order_id, $client_id, $_POST);
        if (is_wp_error($res)) {
            wp_send_json_error(array('message' => $res->get_error_message()));
        }

        wp_send_json_success(array(
            'message'   => __('Thank you for your feedback! Your review has been recorded.', 'nymia'),
            'review_id' => $res,
        ));
    }

    /**
     * AJAX: Seller submits public reply.
     */
    public static function ajax_submit_seller_reply() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        $review_id = absint($_POST['review_id'] ?? 0);
        $seller_id = get_current_user_id();
        $reply_text = sanitize_textarea_field($_POST['reply_text'] ?? '');

        $res = self::submit_seller_reply($review_id, $seller_id, $reply_text);
        if (is_wp_error($res)) {
            wp_send_json_error(array('message' => $res->get_error_message()));
        }

        wp_send_json_success(array('message' => __('Public response posted successfully.', 'nymia')));
    }

    /**
     * AJAX: Get public reviews for a sales rep.
     */
    public static function ajax_get_rep_reviews() {
        $rep_id = absint($_GET['rep_id'] ?? 0);
        $reviews = self::get_rep_reviews($rep_id);
        $score = self::recalculate_rep_success_score($rep_id);
        wp_send_json_success(array('reviews' => $reviews, 'metrics' => $score));
    }

    /**
     * Calculate comprehensive dynamic Trust Metrics for a Sales Representative.
     * Computes:
     * - Average Rating (out of 5.0) & Total Reviews
     * - Average Response Time (delta between client's first message and Sales Rep's first reply)
     * - Order Completion Rate ((Completed Orders / Total Orders) * 100)
     *
     * @param int $rep_id
     * @return array
     */
    public static function get_rep_trust_metrics($rep_id) {
        global $wpdb;
        $rep_id = absint($rep_id);
        $table_reviews = $wpdb->prefix . 'marketplace_reviews';
        $table_posts = $wpdb->posts;
        $table_threads = $wpdb->prefix . 'marketplace_chat_threads';
        $table_messages = $wpdb->prefix . 'marketplace_messages';

        // 1. Average Rating & Reviews Count
        $rating_data = $wpdb->get_row($wpdb->prepare("
            SELECT AVG(overall_rating) as avg_rating, COUNT(id) as total_reviews
            FROM {$table_reviews}
            WHERE rep_id = %d AND is_hidden = 0
        ", $rep_id), ARRAY_A);

        $avg_rating = !empty($rating_data['avg_rating']) ? round((float) $rating_data['avg_rating'], 1) : 5.0;
        $total_reviews = !empty($rating_data['total_reviews']) ? (int) $rating_data['total_reviews'] : 0;

        // 2. Order Completion Rate: (Completed / Total) * 100
        $orders_stats = $wpdb->get_row($wpdb->prepare("
            SELECT 
                COUNT(p.ID) as total_orders,
                SUM(CASE WHEN p.post_status IN ('wc-completed', 'completed') THEN 1 ELSE 0 END) as completed_orders
            FROM {$table_posts} p
            INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_nymia_rep_id' AND pm.meta_value = %d
            WHERE p.post_type = 'shop_order'
        ", $rep_id), ARRAY_A);

        $total_orders = (int) ($orders_stats['total_orders'] ?? 0);
        $completed_orders = (int) ($orders_stats['completed_orders'] ?? 0);

        if ($total_orders > 0) {
            $completion_pct = round(($completed_orders / $total_orders) * 100, 1);
            $completion_rate = $completion_pct . '%';
        } else {
            $completion_rate = '100%';
        }

        // 3. Average Response Time (delta between client first message and rep first reply)
        $threads = $wpdb->get_col($wpdb->prepare("
            SELECT id FROM {$table_threads} WHERE rep_id = %d
        ", $rep_id));

        $deltas = array();
        if (!empty($threads)) {
            foreach ($threads as $tid) {
                $first_client_msg = $wpdb->get_var($wpdb->prepare("
                    SELECT created_at FROM {$table_messages}
                    WHERE thread_id = %d AND sender_id != %d
                    ORDER BY id ASC LIMIT 1
                ", $tid, $rep_id));

                if ($first_client_msg) {
                    $first_rep_reply = $wpdb->get_var($wpdb->prepare("
                        SELECT created_at FROM {$table_messages}
                        WHERE thread_id = %d AND sender_id = %d AND created_at > %s
                        ORDER BY id ASC LIMIT 1
                    ", $tid, $rep_id, $first_client_msg));

                    if ($first_rep_reply) {
                        $diff = strtotime($first_rep_reply) - strtotime($first_client_msg);
                        if ($diff > 0 && $diff < 7 * DAY_IN_SECONDS) {
                            $deltas[] = $diff;
                        }
                    }
                }
            }
        }

        if (!empty($deltas)) {
            $avg_seconds = array_sum($deltas) / count($deltas);
            if ($avg_seconds < 3600) {
                $avg_response_time = max(1, round($avg_seconds / 60)) . ' mins';
            } elseif ($avg_seconds < 86400) {
                $avg_response_time = round($avg_seconds / 3600, 1) . ' hours';
            } else {
                $avg_response_time = round($avg_seconds / 86400, 1) . ' days';
            }
        } else {
            $avg_response_time = '< 1 hour';
        }

        $seller_level = get_user_meta($rep_id, '_nymia_seller_level', true) ?: 'Top Rated';

        return array(
            'rep_id'                => $rep_id,
            'avg_rating'            => number_format($avg_rating, 1),
            'rating_stars'          => '★ ' . number_format($avg_rating, 1),
            'total_reviews'         => $total_reviews,
            'reviews_label'         => sprintf(_n('%d review', '%d reviews', $total_reviews, 'nymia'), $total_reviews),
            'avg_response_time'     => $avg_response_time,
            'completion_rate'       => $completion_rate,
            'completed_orders'      => $completed_orders,
            'total_orders'          => $total_orders,
            'seller_level'          => $seller_level,
        );
    }

    /**
     * Calculate dynamic trust metrics for a specific gig.
     *
     * @param int $gig_id
     * @return array
     */
    public static function get_gig_trust_metrics($gig_id) {
        global $wpdb;
        $gig_id = absint($gig_id);
        $table_reviews = $wpdb->prefix . 'marketplace_reviews';
        $table_posts = $wpdb->posts;

        // Fetch direct gig reviews (native + imported)
        $gig_data = $wpdb->get_row($wpdb->prepare("
            SELECT AVG(r.overall_rating) as avg_rating, COUNT(r.id) as total_reviews
            FROM {$table_reviews} r
            WHERE r.is_hidden = 0 AND (
                r.gig_id = %d
                OR r.wc_order_id IN (
                    SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_nymia_gig_id' AND meta_value = %d
                )
            )
        ", $gig_id, $gig_id), ARRAY_A);

        $avg_rating = !empty($gig_data['avg_rating']) ? round((float) $gig_data['avg_rating'], 1) : 5.0;
        $total_reviews = !empty($gig_data['total_reviews']) ? (int) $gig_data['total_reviews'] : 0;

        // Count orders placed for this gig
        $total_orders = (int) $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(p.ID) FROM {$table_posts} p
            INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_nymia_gig_id' AND pm.meta_value = %d
            WHERE p.post_type = 'shop_order'
        ", $gig_id));

        return array(
            'gig_id'        => $gig_id,
            'avg_rating'    => number_format($avg_rating, 1),
            'rating_stars'  => '★ ' . number_format($avg_rating, 1),
            'total_reviews' => $total_reviews,
            'total_orders'  => $total_orders,
        );
    }

    /**
     * AJAX endpoint to return Trust Metrics for a Rep or Gig.
     */
    public static function ajax_get_trust_metrics() {
        $rep_id = absint($_GET['rep_id'] ?? 0);
        $gig_id = absint($_GET['gig_id'] ?? 0);

        $res = array();
        if ($rep_id) {
            $res['rep_metrics'] = self::get_rep_trust_metrics($rep_id);
        }
        if ($gig_id) {
            $res['gig_metrics'] = self::get_gig_trust_metrics($gig_id);
        }

        wp_send_json_success($res);
    }

    /**
     * AJAX Handler: Save or Update an Imported / Verified Review
     */
    public static function ajax_import_review() {
        check_ajax_referer('nymia_review_action', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized permission.', 'nymia')));
            return;
        }

        global $wpdb;
        $table_reviews = $wpdb->prefix . 'marketplace_reviews';

        $review_id     = absint($_POST['review_id'] ?? 0);
        $client_name   = sanitize_text_field($_POST['client_name'] ?? 'Fiverr Buyer');
        $client_country= sanitize_text_field($_POST['client_country'] ?? '');
        $gig_id        = absint($_POST['gig_id'] ?? 0);
        $overall_rating= floatval($_POST['overall_rating'] ?? 5.0);
        $public_review = sanitize_textarea_field($_POST['public_review'] ?? '');
        $review_date   = sanitize_text_field($_POST['review_date'] ?? date('M j, Y'));
        $platform      = sanitize_text_field($_POST['platform'] ?? 'Fiverr');
        $proof_url     = esc_url_raw($_POST['proof_screenshot_url'] ?? '');
        $is_featured   = isset($_POST['is_featured']) ? absint($_POST['is_featured']) : (($overall_rating >= 4.8) ? 1 : 0);

        if (empty($public_review)) {
            wp_send_json_error(array('message' => __('Please enter review feedback text.', 'nymia')));
            return;
        }

        $review_data = array(
            'wc_order_id'             => 0,
            'client_id'               => 1,
            'rep_id'                  => 1,
            'gig_id'                  => $gig_id,
            'client_name'             => $client_name,
            'client_country'          => $client_country,
            'overall_rating'          => $overall_rating,
            'service_described_rating'=> 5,
            'communication_rating'    => 5,
            'recommendation_rating'   => 5,
            'public_review'           => $public_review,
            'review_date'             => $review_date,
            'platform'                => $platform,
            'proof_screenshot_url'    => $proof_url,
            'is_imported'             => 1,
            'is_featured'             => $is_featured,
            'display_order'           => 0,
            'is_hidden'               => 0,
            'created_at'              => current_time('mysql'),
        );

        if ($review_id > 0) {
            $wpdb->update($table_reviews, $review_data, array('id' => $review_id));
        } else {
            $wpdb->insert($table_reviews, $review_data);
            $review_id = $wpdb->insert_id;
        }

        wp_send_json_success(array(
            'message'   => __('Review successfully saved and published!', 'nymia'),
            'review_id' => $review_id,
        ));
    }

    /**
     * AJAX Handler: Delete a Review
     */
    public static function ajax_delete_review() {
        check_ajax_referer('nymia_review_action', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized permission.', 'nymia')));
            return;
        }

        global $wpdb;
        $table_reviews = $wpdb->prefix . 'marketplace_reviews';
        $review_id = absint($_POST['review_id'] ?? 0);

        if ($review_id) {
            $wpdb->delete($table_reviews, array('id' => $review_id));
            wp_send_json_success(array('message' => __('Review deleted.', 'nymia')));
            return;
        }

        wp_send_json_error(array('message' => __('Invalid review ID.', 'nymia')));
    }

    /**
     * AJAX Handler: Upload Proof Screenshot to Media Library
     */
    public static function ajax_upload_proof_screenshot() {
        check_ajax_referer('nymia_review_action', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized permission.', 'nymia')));
            return;
        }

        if (empty($_FILES['screenshot'])) {
            wp_send_json_error(array('message' => __('No file uploaded.', 'nymia')));
            return;
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $file = $_FILES['screenshot'];
        $upload_overrides = array('test_form' => false);
        $movefile = wp_handle_upload($file, $upload_overrides);

        if ($movefile && !isset($movefile['error'])) {
            wp_send_json_success(array(
                'url'  => $movefile['url'],
                'file' => $movefile['file'],
            ));
        } else {
            wp_send_json_error(array('message' => $movefile['error'] ?? __('Failed to upload image.', 'nymia')));
        }
    }

    /**
     * AJAX Handler: Toggle Review Favorite / Shortlist status
     */
    public static function ajax_toggle_review_featured() {
        check_ajax_referer('nymia_review_action', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized permission.', 'nymia')));
            return;
        }

        global $wpdb;
        $table_reviews = $wpdb->prefix . 'marketplace_reviews';
        $review_id = absint($_POST['review_id'] ?? 0);

        if (!$review_id) {
            wp_send_json_error(array('message' => __('Invalid review ID.', 'nymia')));
            return;
        }

        $current = (int) $wpdb->get_var($wpdb->prepare("SELECT is_featured FROM {$table_reviews} WHERE id = %d", $review_id));
        $new_status = ($current === 1) ? 0 : 1;

        $wpdb->update(
            $table_reviews,
            array('is_featured' => $new_status),
            array('id' => $review_id),
            array('%d'),
            array('%d')
        );

        wp_send_json_success(array(
            'review_id'   => $review_id,
            'is_featured' => $new_status,
            'message'     => ($new_status === 1) 
                ? __('Added to Favorite Shortlist (Active in External API & Widget)', 'nymia') 
                : __('Removed from Favorite Shortlist', 'nymia'),
        ));
    }

    /**
     * Register Public REST API Endpoints with CORS support
     */
    public static function register_rest_routes() {
        register_rest_route('nymia/v1', '/reviews', array(
            'methods'             => array('GET', 'OPTIONS'),
            'callback'            => array(__CLASS__, 'get_api_reviews'),
            'permission_callback' => '__return_true',
            'args'                => array(
                'featured' => array(
                    'description' => 'Filter by shortlisted / favorite reviews (1 or true)',
                    'required'    => false,
                ),
                'gig_id' => array(
                    'description' => 'Filter by specific Gig / Service ID',
                    'required'    => false,
                ),
                'limit' => array(
                    'description' => 'Number of reviews to retrieve (1-100)',
                    'default'     => 12,
                ),
                'min_rating' => array(
                    'description' => 'Minimum star rating filter',
                    'default'     => 1.0,
                ),
                'platform' => array(
                    'description' => 'Filter by platform name (Fiverr, Upwork, Direct, etc.)',
                    'required'    => false,
                ),
                'sort' => array(
                    'description' => 'Sort order: featured (default), latest, rating, random',
                    'default'     => 'featured',
                ),
            ),
        ));
    }

    /**
     * REST API Handler: Public Reviews Feed with Cross-Origin (CORS) Access
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public static function get_api_reviews($request) {
        // Guarantee CORS headers so any external website can embed this
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

        if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            return new WP_REST_Response(array('status' => 'ok'), 200);
        }

        global $wpdb;
        $table_reviews = $wpdb->prefix . 'marketplace_reviews';
        $table_gigs    = $wpdb->prefix . 'marketplace_gigs';

        $featured_param = $request->get_param('featured');
        $gig_id         = absint($request->get_param('gig_id') ?? 0);
        $min_rating     = floatval($request->get_param('min_rating') ?? 1.0);
        $limit          = min(100, max(1, absint($request->get_param('limit') ?? 12)));
        $platform       = sanitize_text_field($request->get_param('platform') ?? '');
        $sort           = sanitize_text_field($request->get_param('sort') ?? 'featured');

        $where = "r.is_hidden = 0";

        if ($featured_param !== null && ($featured_param === '1' || $featured_param === 'true' || $featured_param === true || $featured_param === 1)) {
            $where .= " AND r.is_featured = 1";
        }

        if ($gig_id > 0) {
            $where .= $wpdb->prepare(" AND r.gig_id = %d", $gig_id);
        }

        if ($min_rating > 1.0) {
            $where .= $wpdb->prepare(" AND r.overall_rating >= %f", $min_rating);
        }

        if (!empty($platform)) {
            $where .= $wpdb->prepare(" AND r.platform = %s", $platform);
        }

        $order_by = "r.is_featured DESC, r.id DESC";
        if ($sort === 'latest') {
            $order_by = "r.id DESC";
        } elseif ($sort === 'rating') {
            $order_by = "r.overall_rating DESC, r.id DESC";
        } elseif ($sort === 'random') {
            $order_by = "RAND()";
        }

        $gigs_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_gigs}'");
        if ($gigs_exists) {
            $sql = "
                SELECT r.*, g.title as gig_title, g.slug as gig_slug, g.vertical
                FROM {$table_reviews} r
                LEFT JOIN {$table_gigs} g ON r.gig_id = g.id
                WHERE {$where}
                ORDER BY {$order_by}
                LIMIT {$limit}
            ";
        } else {
            $sql = "
                SELECT r.*, '' as gig_title, '' as gig_slug, '' as vertical
                FROM {$table_reviews} r
                WHERE {$where}
                ORDER BY {$order_by}
                LIMIT {$limit}
            ";
        }

        $rows = $wpdb->get_results($sql, ARRAY_A);

        // Overall stats
        $stats_row = $wpdb->get_row("
            SELECT COUNT(*) as total_reviews, AVG(overall_rating) as avg_rating,
                   SUM(CASE WHEN overall_rating >= 4.9 THEN 1 ELSE 0 END) as five_star_count
            FROM {$table_reviews}
            WHERE is_hidden = 0
        ", ARRAY_A);

        $formatted = array();
        if (!empty($rows)) {
            foreach ($rows as $row) {
                $c_name = !empty($row['client_name']) ? $row['client_name'] : 'Verified Buyer';
                $date_str = !empty($row['review_date']) ? $row['review_date'] : date('M j, Y', strtotime($row['created_at']));
                $p_url = !empty($row['proof_screenshot_url']) ? $row['proof_screenshot_url'] : '';
                
                // If proof_url is relative, make it absolute URL for external websites
                if (!empty($p_url) && strpos($p_url, 'http') !== 0) {
                    $p_url = home_url($p_url);
                }

                $avatar_url = !empty($row['client_avatar']) ? $row['client_avatar'] : ('https://api.dicebear.com/7.x/avataaars/svg?seed=' . urlencode($c_name));

                $formatted[] = array(
                    'id'                   => (int) $row['id'],
                    'client_name'          => $c_name,
                    'client_country'       => $row['client_country'] ?? '',
                    'client_avatar'        => $avatar_url,
                    'rating'               => round((float) ($row['overall_rating'] ?? 5.0), 1),
                    'review_text'          => $row['public_review'] ?? ($row['review_text'] ?? ''),
                    'review_date'          => $date_str,
                    'platform'             => !empty($row['platform']) ? $row['platform'] : 'Fiverr',
                    'is_featured'          => (int) ($row['is_featured'] ?? 0),
                    'proof_screenshot_url' => $p_url,
                    'has_proof'            => !empty($p_url),
                    'gig_id'               => (int) ($row['gig_id'] ?? 0),
                    'gig_title'            => $row['gig_title'] ?? '',
                );
            }
        }

        $response_data = array(
            'success'        => true,
            'api_version'    => 'v1',
            'site_name'      => get_bloginfo('name'),
            'site_url'       => home_url('/'),
            'total_reviews'  => (int) ($stats_row['total_reviews'] ?? count($formatted)),
            'average_rating' => round((float) ($stats_row['avg_rating'] ?? 5.0), 1),
            'five_star_count'=> (int) ($stats_row['five_star_count'] ?? 0),
            'returned_count' => count($formatted),
            'reviews'        => $formatted,
        );

        $response = rest_ensure_response($response_data);
        $response->header('Access-Control-Allow-Origin', '*');
        $response->header('Access-Control-Allow-Methods', 'GET, OPTIONS');
        $response->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With');

        return $response;
    }

    /**
     * Handle Standalone iFrame Embed Route (?nymia_embed=reviews)
     */
    public static function handle_embed_template() {
        if (isset($_GET['nymia_embed']) && $_GET['nymia_embed'] === 'reviews') {
            $embed_file = get_template_directory() . '/template-parts/embed-reviews.php';
            if (file_exists($embed_file)) {
                include $embed_file;
                exit;
            }
        }
    }

    /**
     * Public Helper: Retrieve Reviews for Homepage Carousel & Widgets
     *
     * @param int  $limit Max reviews to return
     * @param int  $gig_id Optional Gig ID filter
     * @param bool $featured_only Optional filter for only shortlisted / favorite reviews
     * @return array
     */
    public static function get_homepage_reviews($limit = 12, $gig_id = 0, $featured_only = false) {
        global $wpdb;
        $table_reviews = $wpdb->prefix . 'marketplace_reviews';
        $table_gigs = $wpdb->prefix . 'marketplace_gigs';

        // Check if reviews table exists
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_reviews}'");
        if (!$table_exists) {
            return array();
        }

        $where = "r.is_hidden = 0";
        if ($featured_only) {
            $where .= " AND r.is_featured = 1";
        }
        if ($gig_id > 0) {
            $where .= $wpdb->prepare(" AND r.gig_id = %d", $gig_id);
        }

        // Prioritize shortlisted (featured) reviews first, then newest
        $order_by = "r.is_featured DESC, r.id DESC";

        // Check if gigs table exists before joining
        $gigs_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_gigs}'");
        if ($gigs_exists) {
            $sql = $wpdb->prepare("
                SELECT r.*, g.title as gig_title, g.slug as gig_slug, g.vertical
                FROM {$table_reviews} r
                LEFT JOIN {$table_gigs} g ON r.gig_id = g.id
                WHERE {$where}
                ORDER BY {$order_by}
                LIMIT %d
            ", $limit);
        } else {
            $sql = $wpdb->prepare("
                SELECT r.*, '' as gig_title, '' as gig_slug, '' as vertical
                FROM {$table_reviews} r
                WHERE {$where}
                ORDER BY {$order_by}
                LIMIT %d
            ", $limit);
        }

        $results = $wpdb->get_results($sql, ARRAY_A);

        $formatted = array();
        if (!empty($results)) {
            foreach ($results as $row) {
                $c_name = !empty($row['client_name']) ? $row['client_name'] : 'Verified Buyer';
                $date_str = !empty($row['review_date']) ? $row['review_date'] : date('M j, Y', strtotime($row['created_at']));
                $platform = !empty($row['platform']) ? $row['platform'] : 'Fiverr';
                $rev_text = !empty($row['public_review']) ? $row['public_review'] : ($row['review_text'] ?? '');
                $p_url = !empty($row['proof_screenshot_url']) ? $row['proof_screenshot_url'] : '';
                if (!empty($p_url) && strpos($p_url, 'http') !== 0) {
                    $p_url = home_url($p_url);
                }

                $formatted[] = array(
                    'id'               => (int) $row['id'],
                    'client_name'      => $c_name,
                    'client_country'   => $row['client_country'] ?? '',
                    'rating'           => (float) ($row['overall_rating'] ?? ($row['rating'] ?? 5.0)),
                    'review_text'      => $rev_text,
                    'review_date'      => $date_str,
                    'platform'         => $platform,
                    'is_featured'      => (int) ($row['is_featured'] ?? 0),
                    'proof_url'        => $p_url,
                    'gig_id'           => (int) ($row['gig_id'] ?? 0),
                    'gig_title'        => $row['gig_title'] ?? '',
                    'gig_slug'         => $row['gig_slug'] ?? '',
                    'vertical'         => $row['vertical'] ?? '',
                );
            }
        }

        return $formatted;
    }
}
