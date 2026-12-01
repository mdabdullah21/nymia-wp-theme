<?php
/**
 * Template Name: Marketplace Services & Gigs Catalog
 * Description: Public Fiverr-style gig catalog displaying all active service verticals, 3-tier packages, search & filters.
 *
 * @package Nymia_Marketplace
 */

get_header();

// =========================================================================
// Check for dedicated Single Gig Route (/services/<slug>/)
// =========================================================================
$gig_slug = get_query_var('gig_slug');
if (empty($gig_slug) && !empty($_GET['gig'])) {
    $gig_slug = sanitize_title($_GET['gig']);
}
if (empty($gig_slug)) {
    $req_path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if (preg_match('#^services/([^/]+)$#i', $req_path, $matches)) {
        $cand = sanitize_title($matches[1]);
        if (!in_array($cand, array('page', 'feed', 'embed'))) {
            $gig_slug = $cand;
        }
    }
}

$single_gig = null;
if (!empty($gig_slug) && class_exists('Nymia_Marketplace_Gigs')) {
    $single_gig = Nymia_Marketplace_Gigs::get_gig($gig_slug);
}

if (!empty($single_gig)) {
    set_query_var('single_gig', $single_gig);
    get_template_part('template-parts/single-gig-view', null, array('single_gig' => $single_gig));
    get_footer();
    return;
}

$gigs = class_exists('Nymia_Marketplace_Gigs') ? Nymia_Marketplace_Gigs::get_all_gigs() : array();
$current_user_id = get_current_user_id();
$can_manage_gigs = current_user_can('manage_options') || (function_exists('Nymia_Marketplace_RBAC::is_sales_rep') && Nymia_Marketplace_RBAC::is_sales_rep($current_user_id));

// Extract all distinct verticals for filter tabs
$verticals = array(
    'All Services',
    'Website Development',
    'WordPress',
    'UI/UX Design',
    'Shopify',
    'Flutter App',
    'Graphics Design',
    'SEO',
    'Webflow',
    'Ads Marketing',
    'Wix'
);

// Fallback gradient schemes for default vertical cards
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

$services_url = home_url('/services/');
?>

<div class="nymia-container">
    <?php get_sidebar(); ?>

    <div class="nymia-main">
        <?php get_template_part('template-parts/header'); ?>

        <div class="nymia-content-wrapper">
            <div class="nymia-content nymia-gigs-catalog-content">

                <!-- 1. Hero Showcase Banner -->
                <div class="nymia-gigs-hero">
                    <div class="nymia-gigs-hero-badge">
                        <span>✦</span> <?php esc_html_e('Vetted Marketplace Service Catalog', 'nymia'); ?>
                    </div>
                    <h1 class="nymia-gigs-hero-title"><?php esc_html_e('Explore Handcrafted Professional Services', 'nymia'); ?></h1>
                    <p class="nymia-gigs-hero-subtitle"><?php esc_html_e('Browse fixed-price gigs with 3-tier deliverable packages, guaranteed turnarounds, live escrow milestones, and direct specialist chat.', 'nymia'); ?></p>

                    <?php if ($can_manage_gigs): ?>
                        <div class="nymia-gigs-admin-cta" style="margin-top: 18px;">
                            <button type="button" class="nymia-btn-post-gig" id="nymiaBtnOpenPostGig">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                <span><?php esc_html_e('Post New Gig', 'nymia'); ?></span>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- 2. Search & Category Filters + Sorting & Price Range -->
                <div class="nymia-gigs-controls-bar">
                    <!-- Top Controls Row: Search + Sort Dropdown + Price Filter -->
                    <div style="display: flex; gap: 14px; align-items: center; justify-content: space-between; flex-wrap: wrap; margin-bottom: 14px; width: 100%;">
                        <!-- Search Input -->
                        <div class="nymia-gigs-search-wrap" style="flex: 1 1 280px;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <input type="text" id="nymiaGigSearchInput" placeholder="<?php esc_attr_e('Search gigs or keywords (e.g. WordPress, UI/UX, Speed)...', 'nymia'); ?>" autocomplete="off" />
                        </div>

                        <!-- Sort & Price Filter Group -->
                        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                            <!-- Sort Dropdown -->
                            <select id="nymiaGigSortSelect" class="nymia-gig-sort-select" style="background: #15151c; border: 1px solid rgba(255,255,255,0.12); color: #fff; padding: 10px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; outline: none; cursor: pointer;">
                                <option value="default"><?php esc_html_e('Sort: Recommended', 'nymia'); ?></option>
                                <option value="price-low"><?php esc_html_e('Price: Low to High', 'nymia'); ?></option>
                                <option value="price-high"><?php esc_html_e('Price: High to Low', 'nymia'); ?></option>
                                <option value="rating"><?php esc_html_e('Top Rated', 'nymia'); ?></option>
                                <option value="orders"><?php esc_html_e('Most Orders', 'nymia'); ?></option>
                            </select>

                            <!-- Price Range Filter -->
                            <div class="nymia-gig-price-filter" style="display: inline-flex; align-items: center; gap: 6px; background: #15151c; border: 1px solid rgba(255,255,255,0.12); border-radius: 8px; padding: 4px 10px;">
                                <span style="font-size: 12px; color: rgba(255,255,255,0.6); font-weight: 600;"><?php esc_html_e('Price:', 'nymia'); ?></span>
                                <input type="number" id="nymiaMinPrice" placeholder="Min $" min="0" style="width: 65px; background: transparent; border: none; color: #fff; font-size: 13px; outline: none;" />
                                <span style="color: rgba(255,255,255,0.4);">-</span>
                                <input type="number" id="nymiaMaxPrice" placeholder="Max $" min="0" style="width: 65px; background: transparent; border: none; color: #fff; font-size: 13px; outline: none;" />
                            </div>
                        </div>
                    </div>

                    <!-- Category Filter Pills -->
                    <div class="nymia-gigs-filter-scroll">
                        <div class="nymia-gigs-filter-pills" id="nymiaGigFilterPills">
                            <?php foreach ($verticals as $idx => $vert): ?>
                                <button type="button" class="nymia-gig-pill <?php echo ($idx === 0) ? 'active' : ''; ?>" data-vertical="<?php echo esc_attr($vert === 'All Services' ? 'all' : $vert); ?>">
                                    <?php echo esc_html($vert); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- 3. Gig Cards Grid (Fiverr-Style Row) -->
                <div class="nymia-gigs-grid" id="nymiaGigsGrid">
                    <?php if (!empty($gigs)): ?>
                        <?php foreach ($gigs as $index => $g):
                            $tiers = $g['pricing_tiers'] ?? array();
                            $basic = $tiers['basic'] ?? array();
                            $std   = $tiers['standard'] ?? array();
                            $prem  = $tiers['premium'] ?? array();

                            $starting_price = !empty($basic['price']) ? (float) $basic['price'] : 50.00;
                            $bg_style = !empty($g['thumbnail_url']) 
                                ? 'background-image: url(' . esc_url($g['thumbnail_url']) . ');' 
                                : 'background: ' . ($vertical_gradients[$g['vertical']] ?? 'linear-gradient(135deg, #1e1e24 0%, #2b2b36 100%)') . ';';
                            
                            $specialist = function_exists('nymia_get_gig_specialist') ? nymia_get_gig_specialist($g) : array('name' => 'Aanur Studio', 'level' => 'Vetted Agency', 'avatar' => get_template_directory_uri() . '/assets/images/nymia-logo.jpg');
                            $seller_name = $specialist['name'];
                            $seller_level = $specialist['level'];
                            $seller_avatar = $specialist['avatar'];
                            $metrics = function_exists('nymia_get_gig_resolved_metrics') ? nymia_get_gig_resolved_metrics($g) : array('rating' => 4.9, 'reviews' => 14, 'orders' => 18);
                            $rating = $metrics['rating'];
                            $review_count = $metrics['reviews'];
                            $order_count = $metrics['orders'];
                            $gig_url = esc_url(home_url('/services/' . (!empty($g['slug']) ? $g['slug'] . '/' : '?gig=' . $g['id'])));
                        ?>
                            <div class="nymia-gig-card" data-gig-id="<?php echo esc_attr($g['id']); ?>" data-vertical="<?php echo esc_attr($g['vertical']); ?>" data-title="<?php echo esc_attr(strtolower($g['title'])); ?>" data-price="<?php echo esc_attr($starting_price); ?>" data-rating="<?php echo esc_attr($rating); ?>" data-orders="<?php echo esc_attr($order_count); ?>">
                                <!-- Card Media / Banner -->
                                <a href="<?php echo $gig_url; ?>" class="nymia-gig-card-media" style="<?php echo esc_attr($bg_style); ?>">
                                    <?php if (!empty($g['thumbnail_url'])): ?>
                                        <img src="<?php echo esc_url($g['thumbnail_url']); ?>" alt="<?php echo esc_attr($g['title']); ?>" width="400" height="225" style="width:100%; height:100%; object-fit:cover; display:block;" loading="lazy" />
                                    <?php endif; ?>
                                    <div class="nymia-gig-card-media-overlay"></div>
                                    
                                    <!-- Favorite Button -->
                                    <button type="button" class="nymia-gig-favorite-btn" title="<?php esc_attr_e('Save to favorites', 'nymia'); ?>" onclick="event.preventDefault(); event.stopPropagation(); this.classList.toggle('is-saved');">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                        </svg>
                                    </button>

                                    <!-- Vertical Pill Badge -->
                                    <span class="nymia-gig-vertical-badge"><?php echo esc_html($g['vertical']); ?></span>

                                    <!-- Carousel Dots -->
                                    <div class="nymia-gig-card-dots">
                                        <span class="dot active"></span>
                                        <span class="dot"></span>
                                        <span class="dot"></span>
                                        <span class="dot"></span>
                                    </div>
                                </a>

                                <!-- Card Body -->
                                <div class="nymia-gig-card-body">
                                    <!-- Specialist Header Row -->
                                    <div class="nymia-gig-specialist-row">
                                        <div class="nymia-gig-specialist-info">
                                            <img src="<?php echo esc_url($seller_avatar); ?>" class="nymia-gig-specialist-avatar" alt="<?php echo esc_attr($seller_name); ?>" width="28" height="28" loading="lazy" />
                                            <span class="nymia-gig-specialist-name"><?php echo esc_html($seller_name); ?></span>
                                        </div>
                                        <span class="nymia-gig-specialist-level"><?php echo esc_html($seller_level); ?></span>
                                    </div>

                                    <!-- Gig Title -->
                                    <h3 class="nymia-gig-title" title="<?php echo esc_attr($g['title']); ?>">
                                        <a href="<?php echo $gig_url; ?>" style="color:inherit; text-decoration:none;">
                                            <?php echo esc_html($g['title']); ?>
                                        </a>
                                    </h3>

                                    <!-- Rating & Reviews & Orders -->
                                    <div class="nymia-gig-rating-row" style="display:flex; align-items:center; justify-content:space-between;">
                                        <div style="display:flex; align-items:center; gap:4px;">
                                            <span class="nymia-gig-star">★</span>
                                            <strong class="nymia-gig-score"><?php echo number_format($rating, 1); ?></strong>
                                            <span class="nymia-gig-reviews-count">(<?php echo esc_html($review_count); ?> reviews)</span>
                                        </div>
                                        <span class="nymia-gig-orders-badge" style="font-size:11px; color:#ff7a00; background:rgba(255,122,0,0.12); padding:2px 8px; border-radius:12px; font-weight:700;">
                                            📦 <?php echo esc_html($order_count); ?> orders
                                        </span>
                                    </div>

                                    <!-- Pricing Row -->
                                    <div class="nymia-gig-pricing-row">
                                        <span class="nymia-gig-price-label"><?php esc_html_e('From', 'nymia'); ?></span>
                                        <span class="nymia-gig-price-val">US$<?php echo number_format($starting_price, 0); ?></span>
                                    </div>

                                    <!-- Features Footer -->
                                    <div class="nymia-gig-footer-row">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                                        </svg>
                                        <span><?php esc_html_e('Escrow Secured & Quick Delivery', 'nymia'); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="nymia-gigs-empty-state">
                            <p><?php esc_html_e('No active service gigs found.', 'nymia'); ?></p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>

<!-- =========================================================================
 * 4. Interactive Gig Details Modal (3-Tier Packages & In-Chat Order Trigger)
 * ========================================================================= -->
<div class="nymia-gig-modal-backdrop" id="nymiaGigModalBackdrop" style="display:none;">
    <div class="nymia-gig-modal-box">
        <button type="button" class="nymia-gig-modal-close" id="nymiaGigModalClose">&times;</button>
        <div id="nymiaGigModalBody">
            <div style="padding: 40px; text-align: center; color: #a0a0a0;">Loading gig details...</div>
        </div>
    </div>
</div>

<!-- =========================================================================
 * 5. Admin / Specialist "Post New Gig" Form Modal
 * ========================================================================= -->
<?php if ($can_manage_gigs): ?>
<div class="nymia-gig-modal-backdrop" id="nymiaPostGigModalBackdrop" style="display:none;">
    <div class="nymia-gig-modal-box nymia-post-gig-box">
        <button type="button" class="nymia-gig-modal-close" id="nymiaPostGigModalClose">&times;</button>
        <div class="nymia-post-gig-header">
            <h2><?php esc_html_e('Post a New Marketplace Gig', 'nymia'); ?></h2>
            <p><?php esc_html_e('Configure your service vertical, 3-tier pricing packages (Basic, Standard, Premium), scope bullets, and FAQs.', 'nymia'); ?></p>
        </div>

        <form id="nymiaPostGigForm" enctype="multipart/form-data">
            <input type="hidden" name="action" value="nymia_save_gig">
            <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('nymia_marketplace_action'); ?>">
            <input type="hidden" name="gig_id" id="postGigId" value="0">

            <div class="nymia-post-form-grid">
                <!-- Left Column: Core Info -->
                <div class="nymia-post-col">
                    <div class="nymia-post-field">
                        <label for="postGigTitle"><?php esc_html_e('Gig Title *', 'nymia'); ?></label>
                        <input type="text" id="postGigTitle" name="title" required placeholder="e.g. I will build a modern WordPress & WooCommerce website">
                    </div>

                    <div class="nymia-post-field-row">
                        <div class="nymia-post-field">
                            <label for="postGigVertical"><?php esc_html_e('Service Vertical *', 'nymia'); ?></label>
                            <select id="postGigVertical" name="vertical" required>
                                <option value="Website Development">Website Development</option>
                                <option value="WordPress">WordPress</option>
                                <option value="UI/UX Design">UI/UX Design</option>
                                <option value="Shopify">Shopify</option>
                                <option value="Flutter App">Flutter App</option>
                                <option value="Graphics Design">Graphics Design</option>
                                <option value="SEO">SEO</option>
                                <option value="Webflow">Webflow</option>
                                <option value="Ads Marketing">Ads Marketing</option>
                                <option value="Wix">Wix</option>
                            </select>
                        </div>

                        <div class="nymia-post-field">
                            <label for="postGigStatus"><?php esc_html_e('Catalog Status', 'nymia'); ?></label>
                            <select id="postGigStatus" name="status">
                                <option value="active"><?php esc_html_e('Active (Published)', 'nymia'); ?></option>
                                <option value="draft"><?php esc_html_e('Draft (Hidden)', 'nymia'); ?></option>
                            </select>
                        </div>
                    </div>

                    <div class="nymia-post-field">
                        <label for="postGigThumbnail"><?php esc_html_e('Thumbnail / Cover Image', 'nymia'); ?></label>
                        <input type="file" id="postGigThumbnailFile" name="thumbnail_file" accept="image/*">
                        <input type="url" id="postGigThumbnailUrl" name="thumbnail_url" placeholder="Or paste image URL (https://...)" style="margin-top:6px;">
                    </div>

                    <div class="nymia-post-field">
                        <label for="postGigDescription"><?php esc_html_e('Project Overview & Scope Description *', 'nymia'); ?></label>
                        <textarea id="postGigDescription" name="description" rows="5" required placeholder="Describe what makes this service top quality, your process, and deliverables..."></textarea>
                    </div>

                    <div class="nymia-post-field">
                        <label><?php esc_html_e('Preemptive FAQs (Q&A Accordion)', 'nymia'); ?></label>
                        <div id="postGigFaqsContainer">
                            <div class="nymia-post-faq-row">
                                <input type="text" class="post-faq-q" placeholder="Question: e.g. What assets do you require?">
                                <textarea class="post-faq-a" rows="2" placeholder="Answer: e.g. Please share brand logo, copy, and reference links."></textarea>
                            </div>
                        </div>
                        <button type="button" class="nymia-btn-add-faq" id="nymiaBtnAddFaq">+ Add Another FAQ</button>
                    </div>
                </div>

                <!-- Right Column: 3-Tier Packaging -->
                <div class="nymia-post-col">
                    <h3 style="margin-bottom:12px; color:#e67444; font-size:16px;">3-Tier Package Architecture</h3>

                    <!-- Tier 1: Basic -->
                    <div class="nymia-post-tier-card">
                        <h4>Starter Basic</h4>
                        <div class="nymia-post-field-row">
                            <div class="nymia-post-field">
                                <label>Tier Name</label>
                                <input type="text" name="basic_name" value="Starter Basic">
                            </div>
                            <div class="nymia-post-field">
                                <label>Price ($USD)</label>
                                <input type="number" step="1" name="basic_price" value="99" required>
                            </div>
                        </div>
                        <div class="nymia-post-field-row">
                            <div class="nymia-post-field">
                                <label>Turnaround (Days)</label>
                                <input type="number" name="basic_days" value="3" required>
                            </div>
                            <div class="nymia-post-field">
                                <label>Revisions</label>
                                <input type="number" name="basic_revisions" value="2" required>
                            </div>
                        </div>
                        <div class="nymia-post-field">
                            <label>Deliverable Bullets (one per line)</label>
                            <textarea name="basic_bullets" rows="3">1-Page Clean Design
Mobile Responsive Polish
Speed & SEO Optimization</textarea>
                        </div>
                    </div>

                    <!-- Tier 2: Standard -->
                    <div class="nymia-post-tier-card">
                        <h4>Standard Pro</h4>
                        <div class="nymia-post-field-row">
                            <div class="nymia-post-field">
                                <label>Tier Name</label>
                                <input type="text" name="standard_name" value="Standard Pro">
                            </div>
                            <div class="nymia-post-field">
                                <label>Price ($USD)</label>
                                <input type="number" step="1" name="standard_price" value="249" required>
                            </div>
                        </div>
                        <div class="nymia-post-field-row">
                            <div class="nymia-post-field">
                                <label>Turnaround (Days)</label>
                                <input type="number" name="standard_days" value="7" required>
                            </div>
                            <div class="nymia-post-field">
                                <label>Revisions</label>
                                <input type="number" name="standard_revisions" value="4" required>
                            </div>
                        </div>
                        <div class="nymia-post-field">
                            <label>Deliverable Bullets (one per line)</label>
                            <textarea name="standard_bullets" rows="3">Up to 5 Pages Architecture
Dynamic CMS Setup & Blog
Payment Gateway Integration
14-Day Priority Support</textarea>
                        </div>
                    </div>

                    <!-- Tier 3: Premium -->
                    <div class="nymia-post-tier-card">
                        <h4>Premium Enterprise</h4>
                        <div class="nymia-post-field-row">
                            <div class="nymia-post-field">
                                <label>Tier Name</label>
                                <input type="text" name="premium_name" value="Premium Enterprise">
                            </div>
                            <div class="nymia-post-field">
                                <label>Price ($USD)</label>
                                <input type="number" step="1" name="premium_price" value="599" required>
                            </div>
                        </div>
                        <div class="nymia-post-field-row">
                            <div class="nymia-post-field">
                                <label>Turnaround (Days)</label>
                                <input type="number" name="premium_days" value="14" required>
                            </div>
                            <div class="nymia-post-field">
                                <label>Revisions</label>
                                <input type="number" name="premium_revisions" value="8" required>
                            </div>
                        </div>
                        <div class="nymia-post-field">
                            <label>Deliverable Bullets (one per line)</label>
                            <textarea name="premium_bullets" rows="3">Bespoke Enterprise Scope
Custom Database & API Integrations
Security Hardening & Full QA Test
30-Day Post-Launch Escrow Warranty</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="nymia-post-form-actions">
                <button type="button" class="nymia-btn-cancel" id="nymiaBtnCancelPostGig"><?php esc_html_e('Cancel', 'nymia'); ?></button>
                <button type="submit" class="nymia-btn-submit-gig" id="nymiaBtnSubmitGig"><?php esc_html_e('Publish Gig to Catalog', 'nymia'); ?></button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- =========================================================================
 * 6. Inline CSS Styling (Fiverr-Style Modern Theme Design)
 * ========================================================================= -->
<style>
.nymia-gigs-catalog-content {
    max-width: 1360px;
    margin: 0 auto;
    padding: 24px 20px 60px 20px;
}

/* 1. Hero Showcase */
.nymia-gigs-hero {
    background: linear-gradient(135deg, rgba(230, 116, 68, 0.08) 0%, rgba(20, 20, 26, 0.95) 100%);
    border: 1px solid rgba(230, 116, 68, 0.25);
    border-radius: 18px;
    padding: 36px 32px;
    margin-bottom: 28px;
    position: relative;
    box-shadow: 0 12px 36px rgba(0,0,0,0.4);
}

.nymia-gigs-hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(230, 116, 68, 0.15);
    border: 1px solid rgba(230, 116, 68, 0.35);
    color: #e67444;
    padding: 4px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 14px;
}

.nymia-gigs-hero-title {
    font-size: 32px;
    font-weight: 800;
    color: #ffffff;
    margin: 0 0 10px 0;
    line-height: 1.25;
}

.nymia-gigs-hero-subtitle {
    font-size: 15px;
    color: #9ca3af;
    max-width: 780px;
    margin: 0;
    line-height: 1.6;
}

.nymia-btn-post-gig {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #e67444 0%, #c45528 100%);
    color: #fff;
    border: none;
    border-radius: 10px;
    padding: 11px 22px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s ease;
    box-shadow: 0 4px 16px rgba(230, 116, 68, 0.35);
}

.nymia-btn-post-gig:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(230, 116, 68, 0.5);
}

/* 2. Controls & Filter Bar */
.nymia-gigs-controls-bar {
    display: flex;
    flex-direction: column;
    gap: 16px;
    margin-bottom: 28px;
}

.nymia-gigs-search-wrap {
    position: relative;
    max-width: 520px;
    width: 100%;
}

.nymia-gigs-search-wrap svg {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    color: #6b7280;
    pointer-events: none;
}

.nymia-gigs-search-wrap input {
    width: 100%;
    background: #18181f;
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 12px;
    padding: 12px 18px 12px 46px;
    color: #ffffff;
    font-size: 14px;
    outline: none;
    box-sizing: border-box;
    transition: border-color 0.2s ease;
}

.nymia-gigs-search-wrap input:focus {
    border-color: #e67444;
    box-shadow: 0 0 0 3px rgba(230, 116, 68, 0.15);
}

.nymia-gigs-filter-scroll {
    overflow-x: auto;
    padding-bottom: 6px;
    scrollbar-width: thin;
}

.nymia-gigs-filter-pills {
    display: flex;
    gap: 10px;
    flex-wrap: nowrap;
}

.nymia-gig-pill {
    background: #18181f;
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: #9ca3af;
    border-radius: 20px;
    padding: 8px 18px;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    white-space: nowrap;
    transition: all 0.2s ease;
}

.nymia-gig-pill:hover {
    color: #ffffff;
    background: #23232c;
    border-color: rgba(255, 255, 255, 0.2);
}

.nymia-gig-pill.active {
    background: #e67444;
    border-color: #e67444;
    color: #ffffff;
    font-weight: 600;
}

/* 3. Fiverr-Style Cards Grid */
.nymia-gigs-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 22px;
    width: 100%;
    box-sizing: border-box;
}

@media (max-width: 560px) {
    .nymia-gigs-grid {
        grid-template-columns: 1fr;
        gap: 16px;
    }
}

.nymia-gig-card {
    background: #14141a;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 14px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    cursor: pointer;
    transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
    box-shadow: 0 4px 16px rgba(0,0,0,0.3);
}

.nymia-gig-card:hover {
    transform: translateY(-4px);
    border-color: rgba(230, 116, 68, 0.4);
    box-shadow: 0 12px 28px rgba(0,0,0,0.5);
}

/* 16:9 Banner Media */
.nymia-gig-card-media {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 9;
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    overflow: hidden;
}

.nymia-gig-card-media-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(0,0,0,0.2) 0%, rgba(0,0,0,0.65) 100%);
}

.nymia-gig-favorite-btn {
    position: absolute;
    top: 10px;
    right: 10px;
    background: rgba(0, 0, 0, 0.45);
    backdrop-filter: blur(4px);
    border: none;
    border-radius: 50%;
    width: 34px;
    height: 34px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    cursor: pointer;
    transition: all 0.2s ease;
    z-index: 2;
}

.nymia-gig-favorite-btn:hover {
    background: rgba(239, 68, 68, 0.25);
    color: #ef4444;
}

.nymia-gig-favorite-btn.is-saved {
    color: #ef4444;
    background: rgba(255, 255, 255, 0.9);
}

.nymia-gig-favorite-btn.is-saved svg {
    fill: #ef4444;
}

.nymia-gig-vertical-badge {
    position: absolute;
    top: 10px;
    left: 10px;
    background: rgba(0, 0, 0, 0.65);
    backdrop-filter: blur(4px);
    color: #ffffff;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 9px;
    border-radius: 6px;
    z-index: 2;
}

.nymia-gig-card-dots {
    position: absolute;
    bottom: 8px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 4px;
    z-index: 2;
}

.nymia-gig-card-dots .dot {
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.4);
}

.nymia-gig-card-dots .dot.active {
    background: #ffffff;
    width: 8px;
    border-radius: 4px;
}

/* Card Body */
.nymia-gig-card-body {
    padding: 14px 16px 16px 16px;
    display: flex;
    flex-direction: column;
    flex: 1;
}

.nymia-gig-specialist-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
}

.nymia-gig-specialist-info {
    display: flex;
    align-items: center;
    gap: 8px;
}

.nymia-gig-specialist-avatar {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    object-fit: cover;
    border: 1px solid rgba(255,255,255,0.2);
}

.nymia-gig-specialist-name {
    font-size: 13px;
    font-weight: 600;
    color: #f3f4f6;
}

.nymia-gig-specialist-level {
    font-size: 11px;
    color: #10b981;
    font-weight: 600;
    background: rgba(16, 185, 129, 0.1);
    padding: 2px 6px;
    border-radius: 4px;
}

.nymia-gig-title {
    font-size: 14px;
    font-weight: 600;
    line-height: 1.45;
    color: #ffffff;
    margin: 0 0 10px 0;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    height: 40px;
}

.nymia-gig-rating-row {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 13px;
    margin-bottom: 12px;
}

.nymia-gig-star {
    color: #f59e0b;
}

.nymia-gig-score {
    color: #ffffff;
}

.nymia-gig-reviews-count {
    color: #9ca3af;
}

.nymia-gig-pricing-row {
    margin-top: auto;
    display: flex;
    align-items: baseline;
    gap: 6px;
    padding-top: 10px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}

.nymia-gig-price-label {
    font-size: 12px;
    color: #9ca3af;
    text-transform: uppercase;
    font-weight: 600;
}

.nymia-gig-price-val {
    font-size: 18px;
    font-weight: 800;
    color: #ffffff;
}

.nymia-gig-footer-row {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    color: #a0aec0;
    margin-top: 6px;
}

.nymia-gig-footer-row svg {
    color: #e67444;
}

/* Modals */
.nymia-gig-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.82);
    backdrop-filter: blur(6px);
    z-index: 10000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    box-sizing: border-box;
    overflow-y: auto;
}

.nymia-gig-modal-box {
    background: #181820;
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 18px;
    max-width: 840px;
    width: 100%;
    position: relative;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 24px 64px rgba(0, 0, 0, 0.7);
    color: #ffffff;
}

.nymia-gig-modal-close {
    position: absolute;
    top: 16px;
    right: 20px;
    font-size: 28px;
    color: #9ca3af;
    background: transparent;
    border: none;
    cursor: pointer;
    line-height: 1;
    z-index: 10;
}

.nymia-gig-modal-close:hover {
    color: #ffffff;
}

/* Post New Gig Form Modal Specifics */
.nymia-post-gig-box {
    max-width: 980px;
    padding: 32px;
}

.nymia-post-gig-header {
    margin-bottom: 24px;
}

.nymia-post-gig-header h2 {
    font-size: 22px;
    margin: 0 0 6px 0;
}

.nymia-post-gig-header p {
    color: #9ca3af;
    font-size: 14px;
    margin: 0;
}

.nymia-post-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
}

@media (max-width: 860px) {
    .nymia-post-form-grid {
        grid-template-columns: 1fr;
    }
}

.nymia-post-field {
    margin-bottom: 14px;
}

.nymia-post-field label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #d1d5db;
    margin-bottom: 6px;
}

.nymia-post-field input[type="text"],
.nymia-post-field input[type="url"],
.nymia-post-field input[type="number"],
.nymia-post-field select,
.nymia-post-field textarea {
    width: 100%;
    background: #111116;
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 8px;
    padding: 10px 14px;
    color: #ffffff;
    font-size: 13px;
    outline: none;
    box-sizing: border-box;
}

.nymia-post-field input:focus,
.nymia-post-field select:focus,
.nymia-post-field textarea:focus {
    border-color: #e67444;
}

.nymia-post-field-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.nymia-post-tier-card {
    background: #111116;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 10px;
    padding: 14px;
    margin-bottom: 14px;
}

.nymia-post-tier-card h4 {
    margin: 0 0 10px 0;
    color: #ffffff;
    font-size: 14px;
}

.nymia-post-faq-row {
    background: #111116;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 8px;
    padding: 10px;
    margin-bottom: 8px;
}

.nymia-btn-add-faq {
    background: transparent;
    border: 1px dashed rgba(255, 255, 255, 0.2);
    color: #e67444;
    padding: 6px 14px;
    border-radius: 6px;
    font-size: 12px;
    cursor: pointer;
}

.nymia-post-form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    margin-top: 24px;
    padding-top: 18px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.nymia-btn-cancel {
    background: transparent;
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: #9ca3af;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
}

.nymia-btn-submit-gig {
    background: linear-gradient(135deg, #e67444 0%, #c45528 100%);
    border: none;
    color: #ffffff;
    padding: 10px 26px;
    border-radius: 8px;
    font-weight: 700;
    cursor: pointer;
}

/* Detail Modal Specifics */
.nymia-modal-hero {
    padding: 30px;
    background: #111116;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.nymia-modal-title {
    font-size: 24px;
    font-weight: 800;
    margin: 0 0 12px 0;
}

.nymia-modal-tabs-nav {
    display: flex;
    gap: 8px;
    margin-bottom: 20px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    padding-bottom: 10px;
}

.nymia-modal-tab-btn {
    background: transparent;
    border: none;
    color: #9ca3af;
    font-size: 14px;
    font-weight: 600;
    padding: 8px 16px;
    cursor: pointer;
    border-radius: 8px;
}

.nymia-modal-tab-btn.active {
    background: rgba(230, 116, 68, 0.15);
    color: #e67444;
}

.nymia-modal-tier-price-row {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    margin-bottom: 16px;
}

.nymia-modal-tier-price {
    font-size: 32px;
    font-weight: 800;
    color: #ffffff;
}

.nymia-modal-tier-meta {
    display: flex;
    gap: 16px;
    color: #9ca3af;
    font-size: 13px;
    margin-bottom: 16px;
}

.nymia-modal-bullets {
    list-style: none;
    padding: 0;
    margin: 0 0 24px 0;
}

.nymia-modal-bullets li {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 0;
    font-size: 14px;
    color: #e5e7eb;
}

.nymia-modal-bullets li svg {
    color: #10b981;
    flex-shrink: 0;
}

.nymia-modal-actions {
    display: flex;
    gap: 12px;
}

.nymia-modal-btn-order {
    flex: 1;
    background: #e67444;
    color: #fff;
    border: none;
    padding: 14px;
    border-radius: 10px;
    font-weight: 700;
    font-size: 15px;
    cursor: pointer;
    text-align: center;
    text-decoration: none;
}

.nymia-modal-btn-chat {
    flex: 1;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.15);
    color: #fff;
    padding: 14px;
    border-radius: 10px;
    font-weight: 700;
    font-size: 15px;
    cursor: pointer;
    text-align: center;
    text-decoration: none;
}

.nymia-modal-btn-chat:hover {
    background: rgba(255, 255, 255, 0.15);
}
</style>

<!-- =========================================================================
 * 7. Interactive JavaScript (Search, Filter, Modal & Gig Posting)
 * ========================================================================= -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('nymiaGigSearchInput');
    const filterPills = document.querySelectorAll('.nymia-gig-pill');
    const sortSelect = document.getElementById('nymiaGigSortSelect');
    const minPriceInput = document.getElementById('nymiaMinPrice');
    const maxPriceInput = document.getElementById('nymiaMaxPrice');
    const gridContainer = document.getElementById('nymiaGigsGrid');
    let cards = Array.from(document.querySelectorAll('.nymia-gig-card'));

    let currentVertical = 'all';
    let searchQuery = '';
    let minPrice = null;
    let maxPrice = null;
    let currentSort = 'default';

    // Parse URL parameters (?category=..., ?vertical=..., ?q=..., ?s=...)
    const urlParams = new URLSearchParams(window.location.search);
    const normalizeCat = str => (str || '').toLowerCase().replace(/[-_\/]+/g, ' ').replace(/\s+/g, ' ').trim();
    const initialCategory = normalizeCat(urlParams.get('category') || urlParams.get('vertical') || '');
    if (initialCategory) {
        let matchedPill = false;
        filterPills.forEach(pill => {
            const pVertRaw = pill.getAttribute('data-vertical') || '';
            const pVert = normalizeCat(pVertRaw);
            const pText = normalizeCat(pill.textContent);
            if (pVert && pVert !== 'all' && (pVert === initialCategory || pVert.includes(initialCategory) || initialCategory.includes(pVert) || pText.includes(initialCategory))) {
                filterPills.forEach(p => p.classList.remove('active'));
                pill.classList.add('active');
                currentVertical = pVertRaw;
                matchedPill = true;
            }
        });
        if (!matchedPill && searchInput) {
            searchInput.value = initialCategory;
            searchQuery = initialCategory;
        }
    }

    const initialSearch = (urlParams.get('q') || urlParams.get('s') || '').trim();
    if (initialSearch && searchInput) {
        searchInput.value = initialSearch;
        searchQuery = initialSearch.toLowerCase();
    }

    // Filter & Sort Logic
    function applyFilters() {
        cards.forEach(card => {
            const cardVertical = card.getAttribute('data-vertical') || '';
            const cardTitle = card.getAttribute('data-title') || '';
            const cardPrice = parseFloat(card.getAttribute('data-price') || '0');

            const matchVertical = (currentVertical === 'all' || cardVertical.toLowerCase() === currentVertical.toLowerCase());
            const matchSearch = (!searchQuery || cardTitle.includes(searchQuery) || cardVertical.toLowerCase().includes(searchQuery));
            const matchMinPrice = (minPrice === null || cardPrice >= minPrice);
            const matchMaxPrice = (maxPrice === null || cardPrice <= maxPrice);

            if (matchVertical && matchSearch && matchMinPrice && matchMaxPrice) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });

        // Dynamic Sorting in Grid
        if (currentSort !== 'default' && gridContainer) {
            const visibleCards = cards.filter(c => c.style.display !== 'none');
            visibleCards.sort((a, b) => {
                const priceA = parseFloat(a.getAttribute('data-price') || '0');
                const priceB = parseFloat(b.getAttribute('data-price') || '0');
                const ratingA = parseFloat(a.getAttribute('data-rating') || '0');
                const ratingB = parseFloat(b.getAttribute('data-rating') || '0');
                const ordersA = parseInt(a.getAttribute('data-orders') || '0', 10);
                const ordersB = parseInt(b.getAttribute('data-orders') || '0', 10);

                if (currentSort === 'price-low') return priceA - priceB;
                if (currentSort === 'price-high') return priceB - priceA;
                if (currentSort === 'rating') return ratingB - ratingA;
                if (currentSort === 'orders') return ordersB - ordersA;
                return 0;
            });
            visibleCards.forEach(card => gridContainer.appendChild(card));
        }
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            currentSort = this.value;
            applyFilters();
        });
    }

    if (minPriceInput) {
        minPriceInput.addEventListener('input', function() {
            const val = parseFloat(this.value);
            minPrice = isNaN(val) ? null : val;
            applyFilters();
        });
    }

    if (maxPriceInput) {
        maxPriceInput.addEventListener('input', function() {
            const val = parseFloat(this.value);
            maxPrice = isNaN(val) ? null : val;
            applyFilters();
        });
    }

    // Category click
    filterPills.forEach(pill => {
        pill.addEventListener('click', function() {
            filterPills.forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            currentVertical = this.getAttribute('data-vertical');
            applyFilters();
        });
    });

    // Search input
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            searchQuery = this.value.trim().toLowerCase();
            applyFilters();
        });
    }

    // Initial filter run
    applyFilters();

    // Modal Details Logic
    const modalBackdrop = document.getElementById('nymiaGigModalBackdrop');
    const modalBody = document.getElementById('nymiaGigModalBody');
    const modalClose = document.getElementById('nymiaGigModalClose');

    function closeServicesModal() {
        if (modalBackdrop) modalBackdrop.style.display = 'none';
        if (history.state && history.state.gig_id) {
            history.pushState(null, '', '<?php echo esc_url(home_url("/services/")); ?>');
        }
    }

    if (modalClose) {
        modalClose.addEventListener('click', closeServicesModal);
    }
    if (modalBackdrop) {
        modalBackdrop.addEventListener('click', (e) => {
            if (e.target === modalBackdrop) closeServicesModal();
        });
    }

    window.addEventListener('popstate', function(e) {
        if (!e.state || !e.state.gig_id) {
            if (modalBackdrop) modalBackdrop.style.display = 'none';
        }
    });

    // Card click -> Open details modal
    cards.forEach(card => {
        card.addEventListener('click', function(e) {
            if (e.target.closest('.nymia-gig-fav-btn') || e.target.closest('button')) {
                return; // Let favorite buttons handle click
            }
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.which === 2) {
                return; // Allow middle-click or cmd/ctrl click to open in new tab natively
            }
            e.preventDefault();
            const gigId = this.getAttribute('data-gig-id');
            if (!gigId) return;

            modalBackdrop.style.display = 'flex';
            modalBody.innerHTML = '<div style="padding: 40px; text-align: center; color: #a0a0a0;">Loading gig details...</div>';

            fetch('<?php echo admin_url("admin-ajax.php"); ?>?action=nymia_get_gig_details&gig_id=' + gigId)
                .then(r => r.json())
                .then(res => {
                    if (res && res.success && res.data.gig) {
                        renderGigModal(res.data.gig);
                        const gigSlug = res.data.gig.slug || res.data.gig.id;
                        try {
                            history.pushState({ gig_id: res.data.gig.id, gig_slug: gigSlug }, '', '<?php echo esc_url(home_url("/services/")); ?>' + gigSlug + '/');
                        } catch(e) {}
                    } else {
                        modalBody.innerHTML = '<div style="padding: 40px; text-align: center; color: #f87171;">Could not load gig.</div>';
                    }
                })
                .catch(err => {
                    console.error(err);
                    modalBody.innerHTML = '<div style="padding: 40px; text-align: center; color: #f87171;">Error loading gig details.</div>';
                });
        });
    });

    function renderGigModal(gig) {
        const stats = gig.stats || { orders: 20, reviews: 15, rating: '4.9' };
        const tiers = gig.pricing_tiers || {};
        const basic = tiers.basic || { name: 'Starter Basic', price: 99, days: 3, revisions: 2, bullets: [] };
        const std   = tiers.standard || { name: 'Standard Pro', price: 249, days: 7, revisions: 4, bullets: [] };
        const prem  = tiers.premium || { name: 'Premium Enterprise', price: 599, days: 14, revisions: 6, bullets: [] };

        let faqsHtml = '';
        if (gig.faqs && gig.faqs.length > 0) {
            faqsHtml = '<div style="margin-top:24px;"><h4 style="margin-bottom:10px; color:#ffffff;">Frequently Asked Questions</h4>';
            gig.faqs.forEach(f => {
                faqsHtml += `
                    <div style="background:#111116; border:1px solid rgba(255,255,255,0.08); border-radius:8px; padding:12px; margin-bottom:8px;">
                        <strong style="display:block; color:#f3f4f6; margin-bottom:4px;">${f.q}</strong>
                        <span style="font-size:13px; color:#9ca3af;">${f.a}</span>
                    </div>
                `;
            });
            faqsHtml += '</div>';
        }

        modalBody.innerHTML = `
            <div class="nymia-modal-hero">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <span style="background:#e67444; color:#fff; font-size:11px; font-weight:700; padding:2px 8px; border-radius:4px; text-transform:uppercase;">${gig.vertical}</span>
                    <span style="background:rgba(255,122,0,0.18); color:#ff7a00; font-size:12px; font-weight:700; padding:3px 10px; border-radius:12px;">📦 ${stats.orders || 18} Orders Completed</span>
                </div>
                <h2 class="nymia-modal-title" style="margin-top:8px;">${gig.title}</h2>
                <div style="display:flex; align-items:center; gap:8px; margin-bottom:10px; font-size:13px; color:#f59e0b; font-weight:700;">
                    <span>★ ${stats.rating || '4.9'}</span>
                    <span style="color:#9ca3af; font-weight:normal;">(${stats.reviews || 22} Verified Reviews)</span>
                </div>
                <p style="font-size:14px; color:#d1d5db; line-height:1.6; margin:0;">${gig.description || ''}</p>
            </div>

            <div style="padding: 24px 30px;">
                <div class="nymia-modal-tabs-nav">
                    <button type="button" class="nymia-modal-tab-btn active" data-tier="basic">Basic ($${basic.price})</button>
                    <button type="button" class="nymia-modal-tab-btn" data-tier="standard">Standard ($${std.price})</button>
                    <button type="button" class="nymia-modal-tab-btn" data-tier="premium">Premium ($${prem.price})</button>
                </div>

                <div id="modalTierContent"></div>

                ${faqsHtml}
            </div>
        `;

        const tierBtns = modalBody.querySelectorAll('.nymia-modal-tab-btn');
        const tierContent = modalBody.querySelector('#modalTierContent');

        function showTier(tierKey) {
            const data = (tierKey === 'standard') ? std : ((tierKey === 'premium') ? prem : basic);
            let bulletsList = '';
            if (data.bullets && data.bullets.length > 0) {
                data.bullets.forEach(b => {
                    bulletsList += `<li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg> ${b}</li>`;
                });
            }

            const checkoutUrl = '<?php echo esc_url(home_url("/checkout/")); ?>?type=gig&id=' + encodeURIComponent(gig.id) + '&tier=' + encodeURIComponent(tierKey);

            tierContent.innerHTML = `
                <div class="nymia-modal-tier-price-row">
                    <h3 style="margin:0; font-size:18px;">${data.name || 'Package'}</h3>
                    <div class="nymia-modal-tier-price">$${parseFloat(data.price).toFixed(2)}</div>
                </div>
                <div class="nymia-modal-tier-meta">
                    <span>⏳ <strong>${data.days || 3} Days</strong> Turnaround</span>
                    <span>🔄 <strong>${data.revisions || 2} Rounds</strong> Revisions</span>
                </div>
                <ul class="nymia-modal-bullets">
                    ${bulletsList}
                </ul>
                <div class="nymia-modal-actions">
                    <a href="${checkoutUrl}" class="nymia-modal-btn-order">Order Service ($${data.price})</a>
                    <a href="<?php echo esc_url(home_url('/messages/')); ?>" class="nymia-modal-btn-chat">Contact Specialist</a>
                </div>
                <div style="margin-top: 14px; text-align: center;">
                    <a href="<?php echo esc_url(home_url('/services/')); ?>${gig.slug ? gig.slug + '/' : '?gig=' + gig.id}" class="nymia-modal-btn-full" style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; color: #ff7a00; font-weight: 700; text-decoration: none; font-size: 14px; padding: 8px 18px; border: 1px solid rgba(255,122,0,0.3); border-radius: 8px; transition: all 0.2s;" onmouseover="this.style.background='rgba(255,122,0,0.1)'" onmouseout="this.style.background='transparent'">
                        <?php esc_html_e('View Full Details', 'nymia'); ?> &rarr;
                    </a>
                </div>
            `;
        }

        tierBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                tierBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                showTier(this.getAttribute('data-tier'));
            });
        });

        // Show default basic tier
        showTier('basic');
    }

    // Auto-open modal if URL contains ?gig=ID
    const targetGigId = urlParams.get('gig');
    if (targetGigId) {
        const targetCard = document.querySelector(`.nymia-gig-card[data-gig-id="${targetGigId}"]`);
        if (targetCard) {
            targetCard.click();
            targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    // Post New Gig Modal Logic
    const btnOpenPostGig = document.getElementById('nymiaBtnOpenPostGig');
    const postGigBackdrop = document.getElementById('nymiaPostGigModalBackdrop');
    const postGigClose = document.getElementById('nymiaPostGigModalClose');
    const btnCancelPostGig = document.getElementById('nymiaBtnCancelPostGig');
    const postGigForm = document.getElementById('nymiaPostGigForm');
    const btnAddFaq = document.getElementById('nymiaBtnAddFaq');

    if (btnOpenPostGig && postGigBackdrop) {
        btnOpenPostGig.addEventListener('click', () => { postGigBackdrop.style.display = 'flex'; });
    }
    if (postGigClose && postGigBackdrop) {
        postGigClose.addEventListener('click', () => { postGigBackdrop.style.display = 'none'; });
    }
    if (btnCancelPostGig && postGigBackdrop) {
        btnCancelPostGig.addEventListener('click', () => { postGigBackdrop.style.display = 'none'; });
    }

    if (btnAddFaq) {
        btnAddFaq.addEventListener('click', function() {
            const container = document.getElementById('postGigFaqsContainer');
            const row = document.createElement('div');
            row.className = 'nymia-post-faq-row';
            row.innerHTML = `
                <input type="text" class="post-faq-q" placeholder="Question: e.g. Do you support revisions?">
                <textarea class="post-faq-a" rows="2" placeholder="Answer: e.g. Yes, we include guaranteed revision rounds."></textarea>
            `;
            container.appendChild(row);
        });
    }

    if (postGigForm) {
        postGigForm.addEventListener('submit', function(e) {
            e.preventDefault();

            // Collect FAQs
            const faqsArr = [];
            const qEls = postGigForm.querySelectorAll('.post-faq-q');
            const aEls = postGigForm.querySelectorAll('.post-faq-a');
            for (let i = 0; i < qEls.length; i++) {
                const q = qEls[i].value.trim();
                const a = aEls[i].value.trim();
                if (q && a) faqsArr.push({ q: q, a: a });
            }

            const formData = new FormData(this);
            formData.append('faqs_json', JSON.stringify(faqsArr));

            const submitBtn = document.getElementById('nymiaBtnSubmitGig');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Publishing...';

            fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(res => {
                if (res && res.success) {
                    alert(res.data.message || 'Gig published successfully!');
                    location.reload();
                } else {
                    alert(res.data && res.data.message ? res.data.message : 'Failed to publish gig.');
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Publish Gig to Catalog';
                }
            })
            .catch(err => {
                console.error(err);
                alert('An error occurred. Please try again.');
                submitBtn.disabled = false;
                submitBtn.textContent = 'Publish Gig to Catalog';
            });
        });
    }
});
</script>

    </div>
</div>

<?php get_footer(); ?>

