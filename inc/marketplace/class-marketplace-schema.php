<?php
/**
 * Marketplace Database Schema & Migration Manager
 *
 * Defines and installs all relational tables for Gigs, Custom Offers, Leads,
 * Rep Wallets, Chat Threads, Messages, Escrow Milestones, Reviews,
 * Disputes, Campaigns, Email Logs, and Immutable Audit Logs.
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nymia_Marketplace_Schema {

    const DB_VERSION = '1.3.0';
    const DB_VERSION_OPTION = 'nymia_marketplace_db_version';

    /**
     * Run table creation via dbDelta and initialize default seed data.
     */
    public static function install() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $tables = array();

        // 1. Service Catalog (Gigs with 3 tiers: Basic, Standard, Premium + Requirements Schema)
        $table_gigs = $wpdb->prefix . 'marketplace_gigs';
        $tables[] = "CREATE TABLE {$table_gigs} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            slug varchar(255) NOT NULL,
            vertical varchar(50) NOT NULL,
            description text NOT NULL,
            thumbnail_url varchar(500) DEFAULT '',
            pricing_tiers longtext NOT NULL,
            requirements_json longtext DEFAULT NULL,
            faqs longtext DEFAULT NULL,
            status varchar(20) NOT NULL DEFAULT 'active',
            created_by bigint(20) unsigned NOT NULL DEFAULT 1,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY vertical (vertical),
            KEY status (status)
        ) {$charset_collate};";

        // 2. Custom Offers (generated in chat by sales reps)
        $table_offers = $wpdb->prefix . 'marketplace_custom_offers';
        $tables[] = "CREATE TABLE {$table_offers} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            thread_id bigint(20) unsigned NOT NULL DEFAULT 0,
            rep_id bigint(20) unsigned NOT NULL,
            client_id bigint(20) unsigned NOT NULL,
            gig_id bigint(20) unsigned DEFAULT NULL,
            title varchar(255) NOT NULL,
            scope_description text NOT NULL,
            amount decimal(10,2) NOT NULL,
            turnaround_days int(11) NOT NULL DEFAULT 3,
            revisions int(11) NOT NULL DEFAULT 2,
            deliverables_json longtext DEFAULT NULL,
            requirements_json longtext DEFAULT NULL,
            offer_status varchar(20) NOT NULL DEFAULT 'pending',
            wc_order_id bigint(20) unsigned DEFAULT NULL,
            expires_at datetime DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY rep_id (rep_id),
            KEY client_id (client_id),
            KEY offer_status (offer_status)
        ) {$charset_collate};";

        // 3. Country Sales Rep Client Intake & Manual Order Leads
        $table_leads = $wpdb->prefix . 'marketplace_intake_leads';
        $tables[] = "CREATE TABLE {$table_leads} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            rep_id bigint(20) unsigned NOT NULL,
            assigned_rep_id bigint(20) unsigned DEFAULT NULL,
            client_name varchar(150) NOT NULL,
            client_email varchar(150) NOT NULL,
            client_phone varchar(50) NOT NULL,
            country_code varchar(10) NOT NULL DEFAULT '',
            brand_name varchar(150) DEFAULT '',
            service_vertical varchar(50) NOT NULL,
            project_brief text NOT NULL,
            budget decimal(10,2) NOT NULL DEFAULT 0.00,
            file_attachments longtext DEFAULT NULL,
            lead_status varchar(20) NOT NULL DEFAULT 'new',
            converted_client_id bigint(20) unsigned DEFAULT NULL,
            wc_order_id bigint(20) unsigned DEFAULT NULL,
            notes text DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY rep_id (rep_id),
            KEY client_email (client_email),
            KEY lead_status (lead_status)
        ) {$charset_collate};";

        // 4. Sales Rep Wallet & Commission Ledger (Pending -> Cleared -> Paid)
        $table_wallets = $wpdb->prefix . 'marketplace_rep_wallets';
        $tables[] = "CREATE TABLE {$table_wallets} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            rep_id bigint(20) unsigned NOT NULL,
            wc_order_id bigint(20) unsigned NOT NULL,
            order_total decimal(10,2) NOT NULL,
            commission_percentage decimal(5,2) NOT NULL,
            commission_amount decimal(10,2) NOT NULL,
            payout_status varchar(20) NOT NULL DEFAULT 'pending',
            cleared_at datetime DEFAULT NULL,
            paid_at datetime DEFAULT NULL,
            payout_method varchar(50) DEFAULT '',
            payout_reference varchar(100) DEFAULT '',
            notes text DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY rep_id (rep_id),
            KEY wc_order_id (wc_order_id),
            KEY payout_status (payout_status)
        ) {$charset_collate};";

        // 5. 3-Column Chat Threads
        $table_threads = $wpdb->prefix . 'marketplace_chat_threads';
        $tables[] = "CREATE TABLE {$table_threads} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            client_id bigint(20) unsigned NOT NULL,
            rep_id bigint(20) unsigned NOT NULL,
            active_order_id bigint(20) unsigned DEFAULT NULL,
            thread_status varchar(20) NOT NULL DEFAULT 'active',
            is_starred_by_rep tinyint(1) NOT NULL DEFAULT 0,
            is_starred_by_client tinyint(1) NOT NULL DEFAULT 0,
            last_message_preview text DEFAULT NULL,
            last_message_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY client_id (client_id),
            KEY rep_id (rep_id),
            KEY active_order_id (active_order_id),
            KEY last_message_at (last_message_at)
        ) {$charset_collate};";

        // 6. Relational Messages with Read Receipts & Delivery States
        $table_messages = $wpdb->prefix . 'marketplace_messages';
        $tables[] = "CREATE TABLE {$table_messages} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            thread_id bigint(20) unsigned NOT NULL,
            sender_id bigint(20) unsigned NOT NULL,
            recipient_id bigint(20) unsigned NOT NULL,
            message_body text NOT NULL,
            attachments_json longtext DEFAULT NULL,
            message_type varchar(30) NOT NULL DEFAULT 'text',
            custom_offer_id bigint(20) unsigned DEFAULT NULL,
            delivery_status varchar(20) NOT NULL DEFAULT 'sent',
            delivered_at datetime DEFAULT NULL,
            seen_at datetime DEFAULT NULL,
            is_safety_flagged tinyint(1) NOT NULL DEFAULT 0,
            is_read tinyint(1) NOT NULL DEFAULT 0,
            read_at datetime DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY thread_id (thread_id),
            KEY sender_id (sender_id),
            KEY recipient_id (recipient_id),
            KEY is_read (is_read),
            KEY delivery_status (delivery_status),
            KEY created_at (created_at)
        ) {$charset_collate};";

        // 7. Escrow Milestones
        $table_escrow = $wpdb->prefix . 'marketplace_escrow_milestones';
        $tables[] = "CREATE TABLE {$table_escrow} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            wc_order_id bigint(20) unsigned NOT NULL,
            sequence_num int(11) NOT NULL DEFAULT 1,
            title varchar(255) NOT NULL,
            deliverable_summary text NOT NULL,
            amount decimal(10,2) NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'pending',
            funded_at datetime DEFAULT NULL,
            submitted_at datetime DEFAULT NULL,
            released_at datetime DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY wc_order_id (wc_order_id),
            KEY status (status)
        ) {$charset_collate};";

        // 8. Reviews Table (marketplace_reviews & nymia_reviews)
        $table_reviews = $wpdb->prefix . 'marketplace_reviews';
        $tables[] = "CREATE TABLE {$table_reviews} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            wc_order_id bigint(20) unsigned NOT NULL,
            order_id bigint(20) unsigned NOT NULL DEFAULT 0,
            client_id bigint(20) unsigned NOT NULL,
            rep_id bigint(20) unsigned NOT NULL,
            sales_rep_id bigint(20) unsigned NOT NULL DEFAULT 0,
            gig_id bigint(20) unsigned DEFAULT NULL,
            overall_rating decimal(2,1) NOT NULL DEFAULT 5.0,
            rating decimal(2,1) NOT NULL DEFAULT 5.0,
            service_described_rating tinyint(2) NOT NULL DEFAULT 5,
            communication_rating tinyint(2) NOT NULL DEFAULT 5,
            recommendation_rating tinyint(2) NOT NULL DEFAULT 5,
            public_review text NOT NULL,
            review_text text NOT NULL,
            private_feedback text DEFAULT NULL,
            seller_public_reply text DEFAULT NULL,
            is_hidden tinyint(1) NOT NULL DEFAULT 0,
            hidden_reason varchar(255) DEFAULT '',
            client_name varchar(255) DEFAULT '',
            client_country varchar(100) DEFAULT '',
            client_avatar varchar(500) DEFAULT '',
            platform varchar(50) DEFAULT 'Fiverr',
            proof_screenshot_url text DEFAULT NULL,
            review_date varchar(100) DEFAULT '',
            is_imported tinyint(1) NOT NULL DEFAULT 0,
            is_featured tinyint(1) NOT NULL DEFAULT 0,
            display_order int(11) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY wc_order_id (wc_order_id),
            KEY order_id (order_id),
            KEY client_id (client_id),
            KEY rep_id (rep_id),
            KEY sales_rep_id (sales_rep_id),
            KEY gig_id (gig_id),
            KEY is_featured (is_featured),
            KEY is_hidden (is_hidden)
        ) {$charset_collate};";

        // Also define wp_nymia_reviews as an explicit table for standard conformity
        $table_nymia_reviews = $wpdb->prefix . 'nymia_reviews';
        $tables[] = "CREATE TABLE {$table_nymia_reviews} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            order_id bigint(20) unsigned NOT NULL,
            wc_order_id bigint(20) unsigned NOT NULL DEFAULT 0,
            client_id bigint(20) unsigned NOT NULL,
            sales_rep_id bigint(20) unsigned NOT NULL,
            rep_id bigint(20) unsigned NOT NULL DEFAULT 0,
            gig_id bigint(20) unsigned DEFAULT NULL,
            rating decimal(2,1) NOT NULL DEFAULT 5.0,
            overall_rating decimal(2,1) NOT NULL DEFAULT 5.0,
            review_text text NOT NULL,
            public_review text NOT NULL,
            service_described_rating tinyint(2) NOT NULL DEFAULT 5,
            communication_rating tinyint(2) NOT NULL DEFAULT 5,
            recommendation_rating tinyint(2) NOT NULL DEFAULT 5,
            private_feedback text DEFAULT NULL,
            seller_public_reply text DEFAULT NULL,
            is_hidden tinyint(1) NOT NULL DEFAULT 0,
            is_featured tinyint(1) NOT NULL DEFAULT 0,
            display_order int(11) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY order_id (order_id),
            KEY client_id (client_id),
            KEY sales_rep_id (sales_rep_id),
            KEY gig_id (gig_id),
            KEY is_featured (is_featured)
        ) {$charset_collate};";

        // 9. Resolution / Dispute Center
        $table_disputes = $wpdb->prefix . 'marketplace_disputes';
        $tables[] = "CREATE TABLE {$table_disputes} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            wc_order_id bigint(20) unsigned NOT NULL,
            initiator_id bigint(20) unsigned NOT NULL,
            respondent_id bigint(20) unsigned NOT NULL,
            reason_category varchar(100) NOT NULL,
            explanation text NOT NULL,
            evidence_json longtext DEFAULT NULL,
            dispute_status varchar(30) NOT NULL DEFAULT 'open',
            resolution_notes text DEFAULT NULL,
            refund_amount decimal(10,2) DEFAULT 0.00,
            resolved_by bigint(20) unsigned DEFAULT NULL,
            resolved_at datetime DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY wc_order_id (wc_order_id),
            KEY initiator_id (initiator_id),
            KEY dispute_status (dispute_status)
        ) {$charset_collate};";

        // 10. Immutable Audit Logs (marketplace_audit_logs & wp_nymia_audit_logs)
        $table_audit = $wpdb->prefix . 'marketplace_audit_logs';
        $tables[] = "CREATE TABLE {$table_audit} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL DEFAULT 0,
            user_role varchar(50) DEFAULT '',
            role varchar(50) DEFAULT '',
            action_key varchar(100) NOT NULL,
            action_type varchar(100) NOT NULL DEFAULT '',
            target_type varchar(50) NOT NULL,
            target_id varchar(100) NOT NULL,
            old_value longtext DEFAULT NULL,
            new_value longtext DEFAULT NULL,
            details_json longtext DEFAULT NULL,
            ip_address varchar(45) NOT NULL DEFAULT '',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            timestamp datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY action_key (action_key),
            KEY action_type (action_type),
            KEY target_type (target_type),
            KEY created_at (created_at),
            KEY timestamp (timestamp)
        ) {$charset_collate};";

        // Explicit wp_nymia_audit_logs table
        $table_nymia_audit = $wpdb->prefix . 'nymia_audit_logs';
        $tables[] = "CREATE TABLE {$table_nymia_audit} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL DEFAULT 0,
            role varchar(50) DEFAULT '',
            action_type varchar(100) NOT NULL,
            target_type varchar(50) NOT NULL DEFAULT 'system',
            target_id varchar(100) NOT NULL DEFAULT '0',
            old_value longtext DEFAULT NULL,
            new_value longtext DEFAULT NULL,
            details_json longtext DEFAULT NULL,
            ip_address varchar(45) NOT NULL DEFAULT '',
            timestamp datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY action_type (action_type),
            KEY target_id (target_id),
            KEY timestamp (timestamp)
        ) {$charset_collate};";

        // 11. Marketing Campaigns
        $table_campaigns = $wpdb->prefix . 'marketplace_campaigns';
        $tables[] = "CREATE TABLE {$table_campaigns} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            target_cohort varchar(50) NOT NULL DEFAULT 'subscriber',
            subject_line varchar(255) NOT NULL,
            email_body longtext NOT NULL,
            campaign_status varchar(20) NOT NULL DEFAULT 'draft',
            total_recipients int(11) NOT NULL DEFAULT 0,
            sent_count int(11) NOT NULL DEFAULT 0,
            delivered_count int(11) NOT NULL DEFAULT 0,
            opened_count int(11) NOT NULL DEFAULT 0,
            clicked_count int(11) NOT NULL DEFAULT 0,
            bounced_count int(11) NOT NULL DEFAULT 0,
            scheduled_at datetime DEFAULT NULL,
            sent_at datetime DEFAULT NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 1,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY target_cohort (target_cohort),
            KEY campaign_status (campaign_status)
        ) {$charset_collate};";

        // 12. Email Dispatch Logs
        $table_email_logs = $wpdb->prefix . 'marketplace_email_logs';
        $tables[] = "CREATE TABLE {$table_email_logs} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            campaign_id bigint(20) unsigned DEFAULT NULL,
            recipient_email varchar(150) NOT NULL,
            recipient_user_id bigint(20) unsigned DEFAULT 0,
            status varchar(30) NOT NULL DEFAULT 'pending',
            error_message text DEFAULT NULL,
            opened_at datetime DEFAULT NULL,
            clicked_at datetime DEFAULT NULL,
            sent_at datetime DEFAULT NULL,
            PRIMARY KEY  (id),
            KEY campaign_id (campaign_id),
            KEY recipient_email (recipient_email),
            KEY status (status)
        ) {$charset_collate};";

        // Execute dbDelta
        foreach ($tables as $sql) {
            dbDelta($sql);
        }

        update_option(self::DB_VERSION_OPTION, self::DB_VERSION);

        // Seed 10 Default Gigs if catalog is empty
        self::seed_default_gigs();
    }

    /**
     * Seeds the 10 core service verticals with structured 3-tier packages.
     */
    public static function seed_default_gigs() {
        global $wpdb;
        $table_gigs = $wpdb->prefix . 'marketplace_gigs';

        $count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_gigs}");
        if ($count > 0) {
            return;
        }

        $default_verticals = array(
            array(
                'title'       => 'High-Converting Website Development',
                'slug'        => 'website-development',
                'vertical'    => 'Website Development',
                'description' => 'Custom full-stack web development with responsive architecture, SEO optimization, and lightning-fast performance.',
                'pricing_tiers' => array(
                    'basic' => array(
                        'name' => 'Starter Web Page',
                        'price' => 199.00,
                        'days' => 3,
                        'revisions' => 2,
                        'bullets' => array('1-Page Landing Design', 'Mobile Responsive', 'Contact Form Integration', 'Speed Optimized'),
                    ),
                    'standard' => array(
                        'name' => 'Business Multi-Page',
                        'price' => 499.00,
                        'days' => 7,
                        'revisions' => 4,
                        'bullets' => array('Up to 5 Pages', 'Dynamic CMS Setup', 'On-Page SEO', 'Social & Analytics Setup'),
                    ),
                    'premium' => array(
                        'name' => 'Custom Enterprise Platform',
                        'price' => 1299.00,
                        'days' => 14,
                        'revisions' => 8,
                        'bullets' => array('Custom Backend & API', 'Payment Gateway Integration', 'Advanced Security Hardening', '30-Day Post-Launch Support'),
                    ),
                ),
                'faqs' => array(
                    array('q' => 'What tech stack do you use?', 'a' => 'We utilize modern PHP, React/Vue, WordPress Headless or custom frameworks based on your technical requirements.'),
                    array('q' => 'Do you provide hosting assistance?', 'a' => 'Yes, we will assist with DNS setup and deployment to AWS, Cloudways, or your server.'),
                ),
            ),
            array(
                'title'       => 'Product UI/UX Design & Wireframing',
                'slug'        => 'ui-ux-design',
                'vertical'    => 'UI/UX Design',
                'description' => 'Figma-first user experience and interface design crafted for conversion, clarity, and retention.',
                'pricing_tiers' => array(
                    'basic' => array('name' => '1 Screen Hero / Landing UI', 'price' => 149.00, 'days' => 2, 'revisions' => 2, 'bullets' => array('Desktop + Mobile UI', 'Figma Source File', 'Component Assets')),
                    'standard' => array('name' => '5-Screen App or Web Prototype', 'price' => 399.00, 'days' => 5, 'revisions' => 3, 'bullets' => array('Clickable Interactive Prototype', 'Design System & Tokens', 'Developer Handoff Guide')),
                    'premium' => array('name' => 'Full App / SaaS Design System', 'price' => 899.00, 'days' => 10, 'revisions' => 5, 'bullets' => array('Up to 15 Screens', 'Comprehensive Component Library', 'User Journey Mapping', 'Micro-interactions')),
                ),
                'faqs' => array(
                    array('q' => 'Will I receive Figma source files?', 'a' => 'Yes, all source Figma files with organized auto-layout components and tokens are included.'),
                ),
            ),
            array(
                'title'       => 'Brand Identity & Graphics Design',
                'slug'        => 'graphics-design',
                'vertical'    => 'Graphics Design',
                'description' => 'Memorable branding, logos, vector illustration, and print/digital collateral.',
                'pricing_tiers' => array(
                    'basic' => array('name' => 'Logo Concepts', 'price' => 99.00, 'days' => 2, 'revisions' => 2, 'bullets' => array('2 Unique Logo Concepts', 'High-Res PNG & Transparent', 'Vector SVG')),
                    'standard' => array('name' => 'Complete Brand Kit', 'price' => 249.00, 'days' => 4, 'revisions' => 4, 'bullets' => array('Logo Suite', 'Color Palette & Typography', 'Social Media Kit', 'Stationery Mockups')),
                    'premium' => array('name' => 'Full Corporate Identity Guidebook', 'price' => 599.00, 'days' => 8, 'revisions' => 6, 'bullets' => array('Complete Brand Guidelines PDF', 'Packaging/App Icon Assets', 'Unlimited Revisions on Concept')),
                ),
                'faqs' => array(),
            ),
            array(
                'title'       => 'Cross-Platform Flutter Mobile App',
                'slug'        => 'flutter-app',
                'vertical'    => 'Flutter App',
                'description' => 'Single codebase iOS and Android mobile applications powered by Flutter and Firebase/REST backend.',
                'pricing_tiers' => array(
                    'basic' => array('name' => 'App UI MVP Prototype', 'price' => 499.00, 'days' => 7, 'revisions' => 2, 'bullets' => array('Flutter 3.x UI', '3 Core Screens', 'Responsive State Management')),
                    'standard' => array('name' => 'Feature-Complete App', 'price' => 1199.00, 'days' => 15, 'revisions' => 4, 'bullets' => array('API Integration', 'Authentication & Profile', 'Push Notifications', 'App Store Ready')),
                    'premium' => array('name' => 'Enterprise Mobile Platform', 'price' => 2499.00, 'days' => 30, 'revisions' => 8, 'bullets' => array('Complete Backend + App', 'Payment Integration', 'Store Publishing Assistance', '60-Day Support')),
                ),
                'faqs' => array(),
            ),
            array(
                'title'       => 'Professional WordPress & WooCommerce Development',
                'slug'        => 'wordpress',
                'vertical'    => 'WordPress',
                'description' => 'Custom theme, plugin engineering, WooCommerce store setups, and performance optimizations.',
                'pricing_tiers' => array(
                    'basic' => array('name' => 'Theme Customization & Fixes', 'price' => 129.00, 'days' => 2, 'revisions' => 2, 'bullets' => array('Bug Fixes or 1 Template Customization', 'Speed Optimization', 'Security Check')),
                    'standard' => array('name' => 'Custom WooCommerce Store', 'price' => 499.00, 'days' => 6, 'revisions' => 4, 'bullets' => array('Full Store Configuration', 'Payment Gateway & Shipping', 'Product Variations', 'Responsive Cart & Checkout')),
                    'premium' => array('name' => 'Bespoke Custom WP Theme / System', 'price' => 1099.00, 'days' => 14, 'revisions' => 6, 'bullets' => array('Tailored Theme From Scratch', 'Custom Post Types & Fields', 'Speed Rating 95+ PageSpeed', 'Schema & Security Audit')),
                ),
                'faqs' => array(),
            ),
            array(
                'title'       => 'Modern Webflow Development & Animations',
                'slug'        => 'webflow',
                'vertical'    => 'Webflow',
                'description' => 'Clean Client-First Webflow builds with dynamic CMS collections and fluid GSAP/Webflow interactions.',
                'pricing_tiers' => array(
                    'basic' => array('name' => '1 Page Landing Page', 'price' => 199.00, 'days' => 3, 'revisions' => 2, 'bullets' => array('Client-First Framework', 'Mobile Breakpoint Polish', 'Basic Interactions')),
                    'standard' => array('name' => 'Full CMS Website', 'price' => 549.00, 'days' => 7, 'revisions' => 4, 'bullets' => array('Up to 5 Pages + 2 CMS Collections', 'Custom Interactions', 'SEO Settings')),
                    'premium' => array('name' => 'Complex Webflow Experience', 'price' => 1199.00, 'days' => 14, 'revisions' => 6, 'bullets' => array('Complex GSAP Scroll Animations', 'Custom Javascript Integrations', 'Figma to Webflow 1:1 Pixel-Perfect')),
                ),
                'faqs' => array(),
            ),
            array(
                'title'       => 'Technical & On-Page SEO Growth',
                'slug'        => 'seo',
                'vertical'    => 'SEO',
                'description' => 'Comprehensive technical site audits, keyword strategies, schema markup, and ranking roadmaps.',
                'pricing_tiers' => array(
                    'basic' => array('name' => 'Site Audit & Action Plan', 'price' => 149.00, 'days' => 3, 'revisions' => 1, 'bullets' => array('Technical Health Audit', 'Indexing Analysis', 'Actionable Fix Checklist')),
                    'standard' => array('name' => 'On-Page Optimization', 'price' => 399.00, 'days' => 7, 'revisions' => 3, 'bullets' => array('10 Pages Optimized', 'Meta Tags & Schema Markup', 'Internal Linking Architecture', 'Keyword Map')),
                    'premium' => array('name' => 'Full SEO Growth Engine', 'price' => 899.00, 'days' => 14, 'revisions' => 5, 'bullets' => array('Complete On-Page + Technical Fixes', 'Competitor Gap Analysis', 'Content Blueprint', 'Monthly Ranking Tracking')),
                ),
                'faqs' => array(),
            ),
            array(
                'title'       => 'High-ROI Ads Marketing & Media Buying',
                'slug'        => 'ads-marketing',
                'vertical'    => 'Ads Marketing',
                'description' => 'Meta (Facebook/Instagram) and Google Ads campaign architecture optimized for lowest CPA and maximum ROAS.',
                'pricing_tiers' => array(
                    'basic' => array('name' => 'Pixel & Campaign Audit', 'price' => 149.00, 'days' => 2, 'revisions' => 1, 'bullets' => array('Conversion API Setup Check', 'Audience Audit', 'Ad Copy Critique')),
                    'standard' => array('name' => '1 Campaign Setup + Creative Strategy', 'price' => 449.00, 'days' => 5, 'revisions' => 3, 'bullets' => array('Targeting & Lookalikes', '3 Ad Sets & 6 Creatives', 'A/B Testing Framework')),
                    'premium' => array('name' => 'Full Omnichannel Ad Engine', 'price' => 999.00, 'days' => 12, 'revisions' => 5, 'bullets' => array('Google Search + Meta Funnel', 'Retargeting Architecture', 'Custom Analytics Dashboard', '14-Day Optimization Review')),
                ),
                'faqs' => array(),
            ),
            array(
                'title'       => 'High-Converting Shopify eCommerce Store',
                'slug'        => 'shopify',
                'vertical'    => 'Shopify',
                'description' => 'Custom Liquid development, app integrations, and conversion-rate optimized Shopify setups.',
                'pricing_tiers' => array(
                    'basic' => array('name' => 'Store Audit & Quick Fixes', 'price' => 149.00, 'days' => 2, 'revisions' => 2, 'bullets' => array('Speed & UX Audit', 'Checkout Optimization', 'Custom Section Setup')),
                    'standard' => array('name' => 'Complete Shopify Setup', 'price' => 599.00, 'days' => 7, 'revisions' => 4, 'bullets' => array('Premium Theme Configuration', 'Up to 25 Products', 'Payment, Taxes & Shipping', 'App Stacks')),
                    'premium' => array('name' => 'Custom Liquid Storefront', 'price' => 1399.00, 'days' => 16, 'revisions' => 6, 'bullets' => array('Custom Section Development', 'Custom Cart Drawer & Upsells', 'Wholesale/B2B Features', 'Speed Score 85+')),
                ),
                'faqs' => array(),
            ),
            array(
                'title'       => 'Creative Wix & Wix Studio Design',
                'slug'        => 'wix',
                'vertical'    => 'Wix',
                'description' => 'Custom Wix Studio responsive builds, Velo code enhancements, and animations.',
                'pricing_tiers' => array(
                    'basic' => array('name' => 'Wix Landing Page', 'price' => 129.00, 'days' => 2, 'revisions' => 2, 'bullets' => array('1-Page Responsive Design', 'Contact Integration', 'Mobile Optimization')),
                    'standard' => array('name' => 'Multi-Page Business Site', 'price' => 399.00, 'days' => 5, 'revisions' => 3, 'bullets' => array('Up to 5 Pages', 'Blog / Portfolio Setup', 'Booking / Store Functionality')),
                    'premium' => array('name' => 'Wix Studio Pro Experience', 'price' => 799.00, 'days' => 10, 'revisions' => 5, 'bullets' => array('Advanced Custom Breakpoints', 'Velo Custom Javascript', 'Custom Database Collections', 'Animations')),
                ),
                'faqs' => array(),
            ),
        );

        foreach ($default_verticals as $vertical_data) {
            $wpdb->insert(
                $table_gigs,
                array(
                    'title'         => $vertical_data['title'],
                    'slug'          => $vertical_data['slug'],
                    'vertical'      => $vertical_data['vertical'],
                    'description'   => $vertical_data['description'],
                    'pricing_tiers' => wp_json_encode($vertical_data['pricing_tiers']),
                    'faqs'          => wp_json_encode($vertical_data['faqs']),
                    'status'        => 'active',
                    'created_by'    => 1,
                    'created_at'    => current_time('mysql'),
                    'updated_at'    => current_time('mysql'),
                ),
                array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s')
            );
        }
    }
}
