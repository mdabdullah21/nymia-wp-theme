<?php
/**
 * Marketplace Settings & External Credentials Manager
 *
 * Provides a unified settings layer supporting both .env/constants
 * and WordPress wp_options fallbacks for:
 * - Stripe Payments & Webhooks
 * - PayPal Checkout & Webhooks
 * - SendGrid / Transactional Email
 * - Twilio SMS & WhatsApp OTP
 * - Realtime WebSocket / Ably / Socket.IO Transport
 * - Escrow & Commission Defaults
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nymia_Marketplace_Settings {

    /**
     * Get a setting with .env/constant precedence, falling back to wp_options.
     *
     * @param string $key Setting key identifier.
     * @param mixed  $default Default value if unset.
     * @return mixed
     */
    public static function get($key, $default = '') {
        $env_key = strtoupper('NYMIA_' . $key);

        // 1. Check if PHP constant is defined (e.g. in wp-config.php or .env loader)
        if (defined($env_key)) {
            return constant($env_key);
        }

        // 2. Check getenv
        $env_val = getenv($env_key);
        if ($env_val !== false && $env_val !== '') {
            return $env_val;
        }

        // 3. Fallback to WordPress option
        $option_val = get_option('nymia_market_' . $key, null);
        if ($option_val !== null) {
            return $option_val;
        }

        return $default;
    }

    /**
     * Update a WordPress option setting.
     *
     * @param string $key
     * @param mixed  $value
     * @return bool
     */
    public static function set($key, $value) {
        return update_option('nymia_market_' . $key, $value);
    }

    /**
     * Get all credential configurations for system health status.
     *
     * @return array
     */
    public static function get_service_status() {
        return array(
            'stripe' => array(
                'configured' => !empty(self::get('stripe_secret_key')),
                'mode'       => self::get('stripe_mode', 'test'),
                'webhook'    => !empty(self::get('stripe_webhook_secret')),
            ),
            'paypal' => array(
                'configured' => !empty(self::get('paypal_client_id')) && !empty(self::get('paypal_secret')),
                'mode'       => self::get('paypal_mode', 'sandbox'),
            ),
            'sendgrid' => array(
                'configured' => !empty(self::get('sendgrid_api_key')),
                'from_email' => self::get('mail_from_email', get_option('admin_email')),
            ),
            'twilio' => array(
                'configured' => !empty(self::get('twilio_sid')) && !empty(self::get('twilio_token')),
                'whatsapp'   => !empty(self::get('twilio_whatsapp_from')),
            ),
            'realtime' => array(
                'provider'   => self::get('realtime_provider', 'polling'), // websocket, ably, pusher, polling
                'configured' => !empty(self::get('realtime_app_key')),
                'heartbeat'  => (int) self::get('realtime_heartbeat_seconds', 50),
            ),
            'escrow' => array(
                'clearance_days'   => (int) self::get('escrow_clearance_days', 14),
                'review_window'    => (int) self::get('client_review_window_days', 3),
                'default_comm_pct' => (float) self::get('default_rep_commission_pct', 15.0),
            ),
        );
    }
}
