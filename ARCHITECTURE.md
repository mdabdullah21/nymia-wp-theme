# Nymia WordPress Theme Architecture & System Specification

## Overview
Nymia (`nymia-wp-theme`) is an enterprise-grade digital services marketplace WordPress theme featuring custom database tables, real-time escrow, automated countdown timers, B2B lead management, dispute handling, live chat workspace, and a cross-origin review syndication engine.

## Subsystems Map

```mermaid
graph TD
    A[Nymia Marketplace Loader] --> B[Custom Schema & DB Tables]
    A --> C[RBAC & Security Guard]
    A --> D[Order Lifecycle & 72h Escrow Cron]
    A --> E[Real-Time Chat Workspace]
    A --> F[Review Importer & OCR Scanner]
    A --> G[Multi-Website REST API & Embed Widget]
    A --> H[B2B Lead Pipeline & Importer]
    A --> I[PDF Invoice Generator & Audit Logs]

    D --> J[wp_marketplace_orders]
    D --> K[wp_marketplace_escrow]
    F --> L[wp_marketplace_reviews]
    E --> M[wp_marketplace_chat]
    G --> L
```

### 1. Database & Schema
- Managed via `inc/marketplace/class-marketplace-schema.php` (DB_VERSION `1.3.0`).
- Tables:
  - `wp_marketplace_gigs`: 3-tier pricing, intake requirements JSON.
  - `wp_marketplace_escrow`: Order escrow ledger, 72h auto-release cron, commission status (`pending`, `cleared`, `voided`).
  - `wp_marketplace_reviews` & `wp_nymia_reviews`: 10-day reviews, qualitative feedback, screenshot proof attachments, `is_featured` toggle.
  - `wp_marketplace_chat`: Message delivery receipts (`sent`, `delivered`, `seen`), network retry queue.
  - `wp_marketplace_leads`: Pipeline stages (`new`, `contacted`, `negotiating`, `converted`, `lost`).
  - `wp_marketplace_audit`: Audit logging for lead reassignment, escrow release, and disputes.

### 2. Multi-Website Syndication & REST API
- **Endpoint:** `GET /wp-json/nymia/v1/reviews?featured=1` (Full CORS enabled).
- **Universal JS Widget:** `assets/js/nymia-reviews-embed.js` (Pure JS, responsive carousel/grid, dark/light theme, built-in lightbox modal for proof screenshots).
- **iFrame Embed:** `/?nymia_embed=reviews&featured=1&theme=dark` via `template-parts/embed-reviews.php`.

### 3. Review Importer & Scanner
- Located in `admin/review-importer.php`.
- Features canvas-based 3x resolution upscale & luminance contrast enhancement for OCR.
- Extracts reviewer username, rating, date, and review body.
- Saves authentic screenshot proof to `wp-content/uploads/reviews/`.
- 1-Click Shortlist toggle for instant API/widget inclusion.

### 4. Build & Deployment Rules
- Packaging script: `build_zip.py`.
- Generates `nymia-wp-theme.zip` and versioned zips with root folder `nymia-wp-theme/`.
- Bumps version in `style.css` before every build.
