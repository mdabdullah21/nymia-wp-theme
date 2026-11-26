---
name: nymia-marketplace
description: Complete architecture, database schema, subsystems, and developer guide for the Nymia WordPress Theme (custom tables, order lifecycle, escrow, chat, review importer, REST API, embed widget, RBAC).
---

# Nymia Marketplace Theme — Comprehensive Architecture & Developer Guide

This skill documents the full-stack architecture, database models, custom subsystems, workflows, and developer rules for the **Nymia WordPress Theme** (`nymia-wp-theme`).

Use this guide whenever inspecting, maintaining, extending, or debugging any part of the Nymia theme, including custom database tables, order lifecycle, escrow, chat, review importer, REST API, external embed widget, or dashboard views.

---

## 1. High-Level Theme Overview

* **Theme Name:** Nymia Theme (`nymia-wp-theme`)
* **Environment:** WordPress 6.0+ | PHP 7.4 to 8.4+ | MySQL / MariaDB / SQLite PDO
* **Architecture Pattern:** Custom Database Tables (via `dbDelta()` in `inc/marketplace/class-marketplace-schema.php`) instead of overloading `wp_posts` / `wp_postmeta` for high-velocity marketplace transactions.
* **Bootstrapper:** Loaded automatically in `functions.php` via `inc/marketplace/marketplace-loader.php` on `after_setup_theme`.
* **RBAC & Isolation:** Multi-tier role isolation (`Nymia_Marketplace_RBAC`):
  1. `administrator` / `super_admin` (Super Admin): Full access to audit logs, dispute overrides, lead distribution, and marketplace configuration.
  2. Sales Reps (`global_sales_rep`, `country_sales_rep`, `regional_sales_rep`): Restricted access to assigned leads, assigned chats, pending/cleared commissions, custom offers, and territory-scoped views.
  3. `client` (Buyer): Frontend client portal, order intake form, payment checkout, delivery review, disputes, and download invoices.
  4. `subscriber`: Marketing lead / prospect cohort (upgraded to `client` upon order).
* **Security Guard:** Non-administrators (sales reps, `client`, `subscriber`) are strictly barred from viewing `/wp-admin/` or seeing the WordPress Admin Bar. They are redirected to `/rep-dashboard/` or `/client-portal/` via `functions.php` and `Nymia_Marketplace_RBAC::enforce_admin_least_privilege()`.

---

## 2. Directory Layout & Key Files

```text
nymia-wp-theme/
├── style.css                          # Theme metadata (Version: 4.2.4), CSS variables & design system
├── functions.php                      # Theme setup, NYMIA_THEME_VERSION, menus, admin-bar security, curated top sellers
├── assets/
│   ├── css/                           # Core & dashboard styles (marketplace-dashboards.css)
│   └── js/
│       ├── nymia-reviews-embed.js     # Universal Cross-Origin Reviews Embed Widget (pure JS + scoped CSS)
│       ├── marketplace-chat.js        # Real-time WebSocket/polling chat workspace script
│       └── marketplace-dashboards.js  # Dashboard AJAX & state handlers
├── admin/
│   └── review-importer.php            # Fiverr review screenshot importer, OCR parser, shortlist & embed generator
├── inc/
│   └── marketplace/
│       ├── marketplace-loader.php            # Master subsystem loader & Admin Hub UI
│       ├── class-marketplace-schema.php      # 14 custom DB tables DDL & auto-migration (DB_VERSION 1.3.0)
│       ├── class-marketplace-rbac.php        # Multi-tier RBAC, territory scope & user meta guards
│       ├── class-marketplace-settings.php    # External services & environment config
│       ├── class-marketplace-order-lifecycle.php # States: awaiting_requirements -> in_progress -> delivered -> completed + 72h hourly cron
│       ├── class-marketplace-commission-engine.php # Rep wallet ledger (Pending -> Cleared -> Paid) & daily cron
│       ├── class-marketplace-gigs.php        # Service catalog & 3-tier pricing management
│       ├── class-marketplace-intake.php      # Country sales rep client intake engine
│       ├── class-marketplace-escrow.php      # Pre-funded escrow & sequential milestones
│       ├── class-marketplace-chat.php        # Chat engine, sent/delivered/seen read receipts, reconnection
│       ├── class-marketplace-reviews.php     # 10-day reviews, REST API (/nymia/v1/reviews), shortlist toggle
│       ├── class-marketplace-disputes.php    # Dispute engine, partial refund calculation, commission voiding
│       ├── class-marketplace-leads-importer.php # B2B Lead pipeline, CSV importer (1,000+ leads), bulk actions
│       ├── class-marketplace-email-campaigns.php # Segmented email marketing & deliverability tracker
│       ├── class-marketplace-invoice.php     # Itemized PDF invoice generator
│       ├── class-marketplace-audit.php       # System audit log tracker
│       └── class-marketplace-payments.php    # Stripe, PayPal, Escrow, and Bangladesh payment gateway stubs
└── template-parts/
    ├── embed-reviews.php              # Standalone iFrame embed template (?nymia_embed=reviews)
    ├── reviews-carousel.php           # Homepage client reviews carousel with proof lightbox
    ├── sidebar-right.php              # Right sidebar curated Top Sellers (vetted sellers layout)
    ├── marketplace-admin-dashboard.php# Super Admin dashboard
    ├── marketplace-rep-dashboard.php  # Sales Representative dashboard
    ├── marketplace-client-portal.php  # Client project portal & requirements intake
    └── marketplace-chat-workspace.php # Real-time chat workspace with delivery ticks
```

---

## 3. Database Schema & Custom Tables

All custom tables are declared in `inc/marketplace/class-marketplace-schema.php` under `Nymia_Marketplace_Schema`:

### 3.1. `wp_marketplace_gigs`
Stores the services catalog with multi-tier pricing and requirement forms.
* `id` (bigint): Primary Key
* `title` (varchar 255): Gig title
* `slug` (varchar 255): Unique URL slug
* `vertical` (varchar 50): Service category (e.g. `web-development`, `shopify`, `ui-ux`)
* `pricing_tiers` (longtext): JSON encoded tiers (`basic`, `standard`, `premium`) with prices, delivery days, and revisions.
* `requirements_json` (longtext): JSON array of mandatory client intake fields.
* `status` (varchar 20): `active`, `paused`, `draft`

### 3.2. Order Lifecycle & Metas
Orders are tracked via standard WooCommerce / custom orders paired with strict lifecycle metas:
* `_nymia_order_status`:
  * `awaiting_requirements` / `in_queue`: Initial state upon checkout. Timer does NOT start until client submits intake form.
  * `in_progress`: Active development state. Countdown delivery timer ticks.
  * `delivered`: Seller delivered files. 72-hour countdown timer begins.
  * `revision_requested`: Client requested changes. Pauses completion timer.
  * `completed`: Approved by client or auto-approved by 72-hour cron. Escrow funds released.
  * `disputed`: Escalated to Super Admin mediation.
  * `cancelled`: Refunded partially or fully.
* `_nymia_deadline_timestamp`: Unix timestamp of target delivery.

### 3.3. `wp_marketplace_escrow_milestones` & `wp_marketplace_rep_wallets`
Guarantees client funds via sequential milestones and manages sales rep commissions.
* `wp_marketplace_escrow_milestones`: Holds order/milestone funds (`held`, `released`, `refunded`, `partially_refunded`).
* `wp_marketplace_rep_wallets`: Tracks rep commissions (`wc_order_id`, `rep_id`, `order_total`, `commission_percentage`, `commission_amount`, `payout_status`: `pending` -> `cleared` -> `paid`).
* **Cron Auto-Release:** `nymia_marketplace_hourly_cron` (in `class-marketplace-order-lifecycle.php`) runs hourly. If an order remains in `delivered` status for > 72 hours without dispute or active revision request, it automatically transitions the order to `completed` and triggers escrow/commission release. `nymia_marketplace_daily_cron` (in `class-marketplace-commission-engine.php`) handles daily commission processing.

### 3.4. `wp_marketplace_reviews` & `wp_nymia_reviews`
Anti-bias qualitative reviews with authentic screenshot proofs.
* `id` (bigint): Primary Key
* `order_id`, `wc_order_id`, `client_id`, `rep_id`, `gig_id`
* `overall_rating` (decimal 2,1): Overall star rating (1.0 to 5.0)
* `service_described_rating`, `communication_rating`, `recommendation_rating` (tinyint 1-5)
* `public_review` (text): Written client feedback
* `private_feedback` (text): Private feedback visible only to Super Admin
* `seller_public_reply` (text): Public response from sales rep
* `proof_screenshot_url` (text): High-resolution URL of the original Fiverr/Upwork screenshot
* `review_date` (varchar 100): Original extracted date (e.g. `Feb 26, 2026`)
* `platform` (varchar 50): `Fiverr`, `Upwork`, `Direct`
* `is_imported` (tinyint 1): `1` if imported via OCR scanner
* `is_featured` (tinyint 1): `1` if shortlisted for Homepage Carousel & External REST API
* `display_order` (int 11): Custom sorting index

### 3.5. `wp_marketplace_chat_threads` & `wp_marketplace_chat_messages`
Chat threads and messages with delivery state verification.
* `wp_marketplace_chat_threads`: Order/client/rep conversation threads.
* `wp_marketplace_chat_messages`: Individual messages (`thread_id`, `sender_id`, `message`, `attachment_url`, `status`: `sent`, `delivered`, `seen`, `created_at`).

### 3.6. Additional Marketplace Tables (14 Total in Schema)
* `wp_marketplace_custom_offers`: Custom offers generated in chat by sales reps.
* `wp_marketplace_intake_leads`: B2B client intake & manual order leads (`lead_status`: `new`, etc., assigned rep, budget, `wc_order_id`).
* `wp_marketplace_disputes`: Resolution Center dispute cases.
* `wp_marketplace_audit_logs` & `wp_nymia_audit_logs`: Immutable audit trails for lead reassignment, escrow release, commission changes, and dispute settlements.
* `wp_marketplace_campaigns` & `wp_marketplace_email_logs`: Segmented email marketing campaigns and deliverability logs.

---

## 4. Fiverr Review Importer & OCR Architecture

Located in `admin/review-importer.php`:
1. **Interactive Dropzone:** Accepts JPG, PNG, WEBP screenshots up to 10MB.
2. **AI Pre-Processing (Canvas Pipeline):**
   * Automatically scales low-resolution screenshots by 3.0x (or 2.0x for large images) to bring font glyphs to the optimal 28-32px height for OCR.
   * Adds a 40px pure-white margin to eliminate edge-detection clipping.
   * Performs grayscale luminance conversion and dynamic contrast stretching (pushes whites to 255, darkens colored text to crisp black).
3. **Extraction Engine:** Integrates browser-based Tesseract.js to scan client name, date, rating, and body text.
4. **Fallback & Review Safeguards:**
   * Includes raw OCR text viewer with a 1-click **"📋 Use Full Raw Text"** button and manual editing inputs.
   * Uploads screenshot to `wp-content/uploads/reviews/` as permanent proof attachment.
   * Clicking reviewer name or "🖼️ View Proof" button triggers a modal lightbox showcasing the original screenshot in full resolution.

---

## 5. Multi-Website Reviews REST API & Universal Embed Widget

Allows the user to syndicate their authentic client reviews onto **any external website** (HTML, WordPress, Webflow, Shopify, React):

### 5.1. REST API Endpoint
* **Route:** `GET /wp-json/nymia/v1/reviews`
* **CORS Support:** Always returns `Access-Control-Allow-Origin: *` to prevent cross-origin browser blocking.
* **Query Parameters:**
  * `featured=1`: Returns only shortlisted favorite reviews (`is_featured = 1`).
  * `gig_id=<id>`: Filters reviews by specific service/gig.
  * `min_rating=4.5`: Minimum rating threshold.
  * `limit=12`: Max reviews to return (1-100).
  * `sort=featured|latest|rating|random`: Sorting order.
* **Response Payload:**
  ```json
  {
    "success": true,
    "api_version": "v1",
    "site_name": "Nymia Marketplace",
    "site_url": "https://example.com/",
    "total_reviews": 15,
    "average_rating": 5.0,
    "five_star_count": 15,
    "returned_count": 4,
    "reviews": [
      {
        "id": 6,
        "client_name": "showtimegaming1",
        "client_country": "United States 🇺🇸",
        "client_avatar": "https://api.dicebear.com/7.x/avataaars/svg?seed=showtimegaming1",
        "rating": 5.0,
        "review_text": "I had a great experience working with this developer...",
        "review_date": "Feb 26, 2026",
        "platform": "Fiverr",
        "is_featured": 1,
        "proof_screenshot_url": "https://example.com/wp-content/uploads/reviews/showtimegaming1-fiverr-proof.png",
        "has_proof": true,
        "gig_id": 1,
        "gig_title": "Shopify Store Development"
      }
    ]
  }
  ```

### 5.2. Universal JavaScript Embed Widget
* **File:** `assets/js/nymia-reviews-embed.js`
* **Zero Dependencies:** Pure vanilla JS + modern scoped CSS. Does not require jQuery or external libraries.
* **Embed Snippet:**
  ```html
  <div id="nymia-reviews-widget" 
       data-api="https://your-site.com/wp-json/nymia/v1/reviews?featured=1" 
       data-theme="dark" 
       data-layout="carousel" 
       data-limit="12"></div>
  <script src="https://your-site.com/wp-content/themes/nymia-wp-theme/assets/js/nymia-reviews-embed.js" async></script>
  ```
* **Features:**
  * Touch-swipe and arrow-navigated smooth carousel slider.
  * Supports `data-layout="grid"` for multi-column grid layout.
  * Supports `data-theme="dark"` (modern dark UI) or `data-theme="light"`.
  * Built-in full-screen screenshot lightbox modal for external sites.

### 5.3. Standalone iFrame Embed
* **URL:** `https://your-site.com/?nymia_embed=reviews&featured=1&theme=dark`
* **File:** `template-parts/embed-reviews.php`
* Used when third-party site builders restrict custom JavaScript (e.g. Notion, Squarespace, Wix).

---

## 6. Frontend Layout & Top Sellers Card System

* **File:** `template-parts/sidebar-right.php`
* **Layout Design:** Modern vertical profile card pattern (like Twitter/LinkedIn):
  * **Header Banner:** 75px fixed cover image with dark gradient overlay and level badge (e.g. `Level 2`).
  * **Avatar Row:** 44px circular avatar with `-22px` negative margin overlapping cleanly at the cover boundary, bordered in orange/white.
  * **Identity Block:** Seller name + `@username` aligned next to avatar with `text-overflow: ellipsis; white-space: nowrap;`.
  * **Dedicated Footer:** Star rating (★ 5.0) and starting price on the left; compact CTA button (`View Gigs &rarr;` or `Follow`) on the right with `white-space: nowrap !important;`.
  * **Error Handling:** All cover and avatar `<img>` tags carry `onerror` handlers falling back to HD Unsplash assets or Dicebear SVGs to guarantee no broken 404 images ever render.

---

## 7. Packaging, Versioning & GitHub Auto-Sync

* **GitHub Repository:** `https://github.com/mdabdullah21/nymia-wp-theme`
* **Auto-Sync Tool:** `sync-github.py` (located in theme root).

### 7.1. Automated Version Bump & GitHub Push
Whenever modifying theme code, functions, or assets, execute the auto-sync script:
```bash
python sync-github.py "Summary of changes made"
```
This automatically:
1. Increments the patch version in both `style.css` (`Version: 4.2.x`) and `functions.php` (`NYMIA_THEME_VERSION`).
2. Stages all changes (`git add -A`).
3. Creates a structured commit: `v4.2.x: Summary of changes made`.
4. Creates a Git version tag: `v4.2.x`.
5. Pushes directly to GitHub: `git push origin main --tags`.

Options:
* `--bump minor` or `--bump major`: Bump minor/major version instead of patch.
* `--bump none`: Commit & push without incrementing version.
* `--set-version 4.3.0`: Manually specify the version.
* `--no-push`: Stage, bump, and commit locally without pushing to GitHub.

### 7.2. Packaging Rules
When packaging for manual upload:
1. Ensure the root folder inside the zip is `nymia-wp-theme/` containing `style.css` and template files.
2. Exclude development/documentation `.md` files (e.g., `SKILL.md`, `THEME-ANALYSIS.md`, `FUNCTION-ISSUES-REPORT.md`).
3. Verification Command:
   ```powershell
   python -c "import zipfile; zf = zipfile.ZipFile(r'c:\Users\Forman\Studio\dashboard\wp-content\themes\nymia-wp-theme.zip'); print('style.css exists:', 'nymia-wp-theme/style.css' in zf.namelist())"
   ```

---

## 8. Developer Quick Reference & AJAX Actions

| Action Hook | Handler Function | Capability / Scope | Purpose |
| :--- | :--- | :--- | :--- |
| `wp_ajax_nymia_import_review` | `Nymia_Marketplace_Reviews::ajax_import_review` | Admin only | Save/Update manual or OCR-scanned review |
| `wp_ajax_nymia_toggle_review_featured` | `Nymia_Marketplace_Reviews::ajax_toggle_review_featured` | Admin only | 1-Click toggle review favorite / API shortlist status |
| `wp_ajax_nymia_delete_review` | `Nymia_Marketplace_Reviews::ajax_delete_review` | Admin only | Permanently delete review row |
| `wp_ajax_nymia_upload_proof_screenshot`| `Nymia_Marketplace_Reviews::ajax_upload_proof_screenshot` | Admin only | Upload screenshot to `wp-content/uploads/reviews/` |
| `wp_ajax_nymia_submit_order_review` | `Nymia_Marketplace_Reviews::ajax_submit_review` | Client / Order Owner | 10-day post-completion order review submission |
| `wp_ajax_nymia_submit_seller_reply` | `Nymia_Marketplace_Reviews::ajax_submit_seller_reply` | Sales Rep assigned | Public reply to client review |
| `wp_ajax_nymia_get_trust_metrics` | `Nymia_Marketplace_Reviews::ajax_get_trust_metrics` | Public / Non-priv | Live trust badges (avg rating, response time, completion rate) |
| `rest_api_init` | `Nymia_Marketplace_Reviews::register_rest_routes` | Public | Registers `/nymia/v1/reviews` with CORS |
| `template_redirect` | `Nymia_Marketplace_Reviews::handle_embed_template` | Public | Serves `?nymia_embed=reviews` iframe template |
