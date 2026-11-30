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
* **RBAC & Isolation:** Strict three-role isolation:
  1. `administrator` (Super Admin): Full access to audit logs, dispute overrides, lead distribution, and marketplace configuration.
  2. `sales_rep` (Sales Representative): Restricted access to assigned leads, assigned chats, pending/cleared commissions, and individual gigs.
  3. `client` (Buyer): Frontend client portal, order intake form, payment checkout, delivery review, disputes, and download invoices.
* **Security Guard:** Non-administrators (`sales_rep`, `client`, `subscriber`) are strictly barred from viewing `/wp-admin/` or seeing the WordPress Admin Bar. They are redirected to `/rep-dashboard` or `/client-portal`.

---

## 2. Directory Layout & Key Files

```text
nymia-wp-theme/
├── style.css                          # Theme metadata (Version: 4.2.4), CSS variables & design system
├── functions.php                      # Theme setup, menus, admin-bar security, curated top sellers
├── build_zip.py                       # Packaging script ensuring valid WordPress zip structure
├── assets/
│   ├── css/                           # Core styles
│   └── js/
│       ├── nymia-reviews-embed.js     # Universal Cross-Origin Reviews Embed Widget (pure JS + scoped CSS)
│       ├── marketplace-chat.js        # Real-time WebSocket/polling chat workspace script
│       └── marketplace-dashboards.js  # Dashboard AJAX & state handlers
├── admin/
│   └── review-importer.php            # Fiverr review screenshot importer, OCR parser, shortlist & embed generator
├── inc/
│   └── marketplace/
│       ├── marketplace-loader.php     # Master subsystem loader & dependency bootstrapper
│       ├── class-marketplace-schema.php      # Custom DB tables DDL & auto-migration (DB_VERSION 1.3.0)
│       ├── class-marketplace-rbac.php        # Role-based access control and user meta guards
│       ├── class-marketplace-order-lifecycle.php # States: awaiting_requirements -> in_progress -> delivered -> completed
│       ├── class-marketplace-escrow.php      # Escrow holding, 72h auto-release cron, commission ledger
│       ├── class-marketplace-chat.php        # Chat engine, sent/delivered/seen read receipts, reconnection
│       ├── class-marketplace-reviews.php     # 10-day reviews, REST API (/nymia/v1/reviews), shortlist toggle
│       ├── class-marketplace-disputes.php    # Dispute engine, partial refund calculation, commission voiding
│       ├── class-marketplace-leads-importer.php # B2B Lead pipeline, CSV importer, bulk actions
│       ├── class-marketplace-invoice.php     # Itemized PDF invoice generator
│       ├── class-marketplace-audit.php       # System audit log tracker
│       └── class-marketplace-payments.php    # Stripe, Escrow, and Bangladesh payment gateway stubs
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

### 3.3. `wp_marketplace_escrow`
Guarantees client funds and manages sales rep commissions.
* `id` (bigint): Primary Key
* `order_id` (bigint): Linked order
* `total_amount` (decimal 10,2): Gross order amount held
* `rep_id` (bigint): Assigned Sales Rep
* `rep_commission_amount` (decimal 10,2): Rep's cut
* `commission_status`: `pending` -> `cleared` -> `paid` (or `voided` / `refunded`)
* `status`: `held`, `released`, `refunded`, `partially_refunded`
* **Cron Auto-Release:** `nymia_marketplace_escrow_auto_release` event runs hourly. If an order remains in `delivered` status for > 72 hours without dispute or active revision request, it automatically transitions order to `completed`, releases escrow funds, and moves commission from `pending` to `cleared`.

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

### 3.5. `wp_marketplace_chat`
Chat messages with delivery state verification.
* `id` (bigint): Primary Key
* `order_id`, `sender_id`, `receiver_id`
* `message` (text): Message content
* `attachment_url` (text): File attachment
* `status`: `sent` (single tick), `delivered` (double grey ticks), `seen` (double blue/green ticks)
* `created_at` (datetime)

### 3.6. `wp_marketplace_leads` & `wp_marketplace_audit`
* `wp_marketplace_leads`: B2B leads with statuses `new`, `contacted`, `negotiating`, `converted`, `lost`, with assigned sales rep.
* `wp_marketplace_audit`: Immutable audit trail for lead reassignment, escrow release, commission changes, and dispute settlements.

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

## 7. Packaging & Theme Versioning Rules

Whenever modifying theme files:
1. **Bump Version:** In `style.css` (line 7), increment `Version: 4.2.x`.
2. **Build Tool:** Run `python build_zip.py` from the `wp-content/` directory.
   * `build_zip.py` guarantees strict WordPress theme zip structure: the root folder inside the zip MUST be `nymia-wp-theme/` containing `style.css` and template files.
   * Automatically packages both `nymia-wp-theme.zip` and the versioned archive (e.g. `nymia-wp-theme (23).zip`).
3. **Verification Command:**
   ```bash
   python -c "import zipfile; zf = zipfile.ZipFile(r'c:\Users\Forman\Studio\nymia\wp-content\themes\nymia-wp-theme.zip'); print('style.css exists:', 'nymia-wp-theme/style.css' in zf.namelist())"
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
