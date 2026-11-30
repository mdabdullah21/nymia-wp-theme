<?php
/**
 * Dashboard 1st Row: Featured Services & Gigs Showcase
 * 
 * Fiverr-style gig cards displayed on the top row of the Nymia Dashboard,
 * complete with 3-tier interactive modal, orders & reviews counters, and escrow guarantee.
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

// Render once per page request
static $nymia_services_row_rendered = false;
if ($nymia_services_row_rendered) {
    return;
}
$nymia_services_row_rendered = true;

$all_gigs = array();
if (class_exists('Nymia_Marketplace_Gigs')) {
    $all_gigs = Nymia_Marketplace_Gigs::get_all_gigs();
}

// Fallback seed gigs if database is fresh or empty
if (empty($all_gigs)) {
    $all_gigs = array(
        array(
            'id' => 1,
            'title' => 'High-Converting Website Development',
            'vertical' => 'Website Development',
            'thumbnail_url' => 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=600&auto=format&fit=crop&q=80',
            'pricing_tiers' => array('basic' => array('price' => 120, 'name' => 'Starter Web', 'days' => 4, 'revisions' => 2, 'bullets' => array('3 Responsive Pages', 'Mobile Optimized', 'Contact Form'))),
            'stats' => array('rating' => 4.9, 'reviews' => 46, 'orders' => 38),
        ),
        array(
            'id' => 5,
            'title' => 'Professional WordPress & WooCommerce Development',
            'vertical' => 'WordPress',
            'thumbnail_url' => 'https://images.unsplash.com/photo-1507238691740-187a5b1d37b8?w=600&auto=format&fit=crop&q=80',
            'pricing_tiers' => array('basic' => array('price' => 85, 'name' => 'Basic Setup', 'days' => 3, 'revisions' => 3, 'bullets' => array('Theme Setup', 'WooCommerce Store', 'Speed Optimized'))),
            'stats' => array('rating' => 5.0, 'reviews' => 64, 'orders' => 52),
        ),
        array(
            'id' => 2,
            'title' => 'Product UI/UX Design & High-Fidelity Wireframing',
            'vertical' => 'UI/UX Design',
            'thumbnail_url' => 'https://images.unsplash.com/photo-1581291518857-4e27b48ff24e?w=600&auto=format&fit=crop&q=80',
            'pricing_tiers' => array('basic' => array('price' => 95, 'name' => 'Design Sprint', 'days' => 3, 'revisions' => 3, 'bullets' => array('Figma Components', 'User Flow', 'Interactive Prototype'))),
            'stats' => array('rating' => 4.9, 'reviews' => 32, 'orders' => 29),
        ),
        array(
            'id' => 9,
            'title' => 'High-Converting Shopify eCommerce Store Setup',
            'vertical' => 'Shopify',
            'thumbnail_url' => 'https://images.unsplash.com/photo-1556742049-0a67c5574f73?w=600&auto=format&fit=crop&q=80',
            'pricing_tiers' => array('basic' => array('price' => 110, 'name' => 'Store Launch', 'days' => 5, 'revisions' => 2, 'bullets' => array('Product Ingestion', 'Payment Gateway', 'Conversion UX'))),
            'stats' => array('rating' => 4.8, 'reviews' => 28, 'orders' => 21),
        ),
    );
}

// Show the top 4 services on the dashboard 1st row
$featured_gigs = array_slice($all_gigs, 0, 4);

$vertical_covers = array(
    'Website Development' => 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=600&auto=format&fit=crop&q=80',
    'WordPress'           => 'https://images.unsplash.com/photo-1507238691740-187a5b1d37b8?w=600&auto=format&fit=crop&q=80',
    'UI/UX Design'        => 'https://images.unsplash.com/photo-1581291518857-4e27b48ff24e?w=600&auto=format&fit=crop&q=80',
    'Shopify'             => 'https://images.unsplash.com/photo-1556742049-0a67c5574f73?w=600&auto=format&fit=crop&q=80',
    'Flutter App'         => 'https://images.unsplash.com/photo-1512941937669-90a1b58e7e9c?w=600&auto=format&fit=crop&q=80',
    'Graphics Design'     => 'https://images.unsplash.com/photo-1626785774573-4b799315345d?w=600&auto=format&fit=crop&q=80',
    'SEO'                 => 'https://images.unsplash.com/photo-1571721795195-a2ca2d3370a9?w=600&auto=format&fit=crop&q=80',
    'Webflow'             => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=600&auto=format&fit=crop&q=80',
    'Ads Marketing'       => 'https://images.unsplash.com/photo-1551836022-d5d88e9218df?w=600&auto=format&fit=crop&q=80',
    'Wix'                 => 'https://images.unsplash.com/photo-1547658719-da2b51169166?w=600&auto=format&fit=crop&q=80',
);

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

$specialist_names = array('Ramzan Haral', 'Tofiqul', 'Ewservices', 'Tanzin', 'Nymia Studio', 'Pro Developer');
$services_page_url = home_url('/services/');
?>

<!-- =========================================================================
 * DASHBOARD 1ST ROW: FEATURED SERVICES SHOWCASE
 * ========================================================================= -->
<section class="nymia-dashboard-services-section">
    <!-- Header Row -->
    <div class="nymia-dash-services-header">
        <div class="nymia-dash-services-title-wrap">
            <div class="nymia-dash-services-badge">
                <span class="nymia-dash-badge-icon">✦</span>
                <span><?php esc_html_e('Vetted Marketplace Services', 'nymia'); ?></span>
            </div>
            <h2 class="nymia-dash-services-title"><?php esc_html_e('Featured Services & Solutions', 'nymia'); ?></h2>
            <p class="nymia-dash-services-subtitle"><?php esc_html_e('Browse fixed-price gigs with 3-tier packages, guaranteed turnarounds, and Escrow protection.', 'nymia'); ?></p>
        </div>
        <a href="<?php echo esc_url($services_page_url); ?>" class="nymia-dash-services-viewall-btn">
            <span><?php esc_html_e('View All Services', 'nymia'); ?></span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
        </a>
    </div>

    <!-- 4-Card Responsive Grid -->
    <div class="nymia-dash-gigs-grid">
        <?php foreach ($featured_gigs as $idx => $g):
            $tiers = $g['pricing_tiers'] ?? array();
            $basic = $tiers['basic'] ?? array();
            $starting_price = !empty($basic['price']) ? (float) $basic['price'] : 85.00;
            $cover_img = !empty($g['thumbnail_url']) ? $g['thumbnail_url'] : ($vertical_covers[$g['vertical']] ?? '');
            $bg_style = !empty($cover_img) 
                ? 'background-image: url(' . esc_url($cover_img) . ');' 
                : 'background: ' . ($vertical_gradients[$g['vertical']] ?? 'linear-gradient(135deg, #1e1e24 0%, #2b2b36 100%)') . ';';
            
            $seller_name = $specialist_names[$idx % count($specialist_names)];
            $seller_avatar = get_template_directory_uri() . '/assets/images/profile.png';
            $stats = $g['stats'] ?? array('orders' => 18, 'reviews' => 14, 'rating' => 4.9);
            // Dynamic Trust Metrics calculation from Reviews Engine
            if (class_exists('Nymia_Marketplace_Reviews')) {
                $gig_trust = Nymia_Marketplace_Reviews::get_gig_trust_metrics($g['id']);
                if (!empty($gig_trust['total_reviews'])) {
                    $stats['rating'] = (float) $gig_trust['avg_rating'];
                    $stats['reviews'] = (int) $gig_trust['total_reviews'];
                    if (!empty($gig_trust['total_orders'])) {
                        $stats['orders'] = (int) $gig_trust['total_orders'];
                    }
                }
            }
            $rating = (float) ($stats['rating'] ?? 4.9);
            $review_count = (int) ($stats['reviews'] ?? 24);
            $order_count = (int) ($stats['orders'] ?? 18);
            $gig_url = esc_url(home_url('/services/' . (!empty($g['slug']) ? $g['slug'] . '/' : '?gig=' . $g['id'])));
        ?>
            <div class="nymia-gig-card nymia-dash-gig-card" data-gig-id="<?php echo esc_attr($g['id']); ?>" data-vertical="<?php echo esc_attr($g['vertical']); ?>">
                <!-- 16:9 Banner Media -->
                <a href="<?php echo $gig_url; ?>" class="nymia-gig-card-media" style="<?php echo esc_attr($bg_style); ?>">
                    <?php if (!empty($g['thumbnail_url'])): ?>
                        <img src="<?php echo esc_url($g['thumbnail_url']); ?>" alt="<?php echo esc_attr($g['title']); ?>" style="width:100%; height:100%; object-fit:cover; display:block;" loading="lazy" />
                    <?php endif; ?>
                    <div class="nymia-gig-card-media-overlay"></div>
                    
                    <!-- Favorite Button -->
                    <button type="button" class="nymia-gig-favorite-btn" title="<?php esc_attr_e('Save to favorites', 'nymia'); ?>" onclick="event.preventDefault(); event.stopPropagation(); this.classList.toggle('is-saved');">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                        </svg>
                    </button>

                    <!-- Vertical Badge -->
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
                            <img src="<?php echo esc_url($seller_avatar); ?>" class="nymia-gig-specialist-avatar" alt="<?php echo esc_attr($seller_name); ?>" />
                            <span class="nymia-gig-specialist-name"><?php echo esc_html($seller_name); ?></span>
                        </div>
                        <span class="nymia-gig-specialist-level">Level 2 ◆◆</span>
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
    </div>
</section>

<!-- =========================================================================
 * Interactive Gig Details Modal for Dashboard
 * ========================================================================= -->
<div class="nymia-gig-modal-backdrop" id="nymiaDashGigModalBackdrop" style="display:none;">
    <div class="nymia-gig-modal-box">
        <button type="button" class="nymia-gig-modal-close" id="nymiaDashGigModalClose">&times;</button>
        <div id="nymiaDashGigModalBody">
            <div style="padding: 40px; text-align: center; color: #a0a0a0;">Loading gig details...</div>
        </div>
    </div>
</div>

<style>
/* Dashboard Services 1st Row Styles */
.nymia-dashboard-services-section {
    margin-bottom: 34px;
    width: 100%;
}

.nymia-dash-services-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    margin-bottom: 20px;
    gap: 16px;
    flex-wrap: wrap;
}

.nymia-dash-services-title-wrap {
    flex: 1;
    min-width: 260px;
}

.nymia-dash-services-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(230, 116, 68, 0.12);
    border: 1px solid rgba(230, 116, 68, 0.3);
    color: #e67444;
    padding: 3px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 8px;
}

.nymia-dash-badge-icon {
    font-size: 12px;
}

.nymia-dash-services-title {
    font-size: 24px;
    font-weight: 800;
    color: #ffffff;
    margin: 0 0 6px 0;
    letter-spacing: -0.02em;
}

.nymia-dash-services-subtitle {
    font-size: 14px;
    color: #9ca3af;
    margin: 0;
    line-height: 1.5;
}

.nymia-dash-services-viewall-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 18px;
    background: #18181f;
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 10px;
    color: #e67444;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s ease;
    white-space: nowrap;
}

.nymia-dash-services-viewall-btn:hover {
    background: #e67444;
    color: #ffffff;
    border-color: #e67444;
    transform: translateX(2px);
}

.nymia-dash-services-viewall-btn svg {
    transition: transform 0.2s ease;
}

.nymia-dash-services-viewall-btn:hover svg {
    transform: translateX(3px);
}

/* Responsive Grid for Featured Gigs */
.nymia-dash-gigs-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 20px;
    width: 100%;
    box-sizing: border-box;
}

@media (max-width: 768px) {
    .nymia-dash-gigs-grid {
        display: flex;
        overflow-x: auto;
        scroll-snap-type: x mandatory;
        -webkit-overflow-scrolling: touch;
        gap: 16px;
        padding-bottom: 12px;
        scrollbar-width: thin;
    }
    .nymia-dash-gig-card {
        flex: 0 0 clamp(260px, 78vw, 300px);
        scroll-snap-align: start;
    }
}

/* Gig Card Styles */
.nymia-dash-gig-card {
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

.nymia-dash-gig-card:hover {
    transform: translateY(-4px);
    border-color: rgba(230, 116, 68, 0.45);
    box-shadow: 0 12px 28px rgba(0,0,0,0.5);
}

.nymia-dash-gig-card .nymia-gig-card-media {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 9;
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    overflow: hidden;
}

.nymia-dash-gig-card .nymia-gig-card-media-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(0,0,0,0.15) 0%, rgba(0,0,0,0.65) 100%);
}

.nymia-dash-gig-card .nymia-gig-favorite-btn {
    position: absolute;
    top: 10px;
    right: 10px;
    background: rgba(0, 0, 0, 0.45);
    backdrop-filter: blur(4px);
    border: none;
    border-radius: 50%;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    cursor: pointer;
    transition: all 0.2s ease;
    z-index: 2;
}

.nymia-dash-gig-card .nymia-gig-favorite-btn:hover {
    background: rgba(239, 68, 68, 0.25);
    color: #ef4444;
}

.nymia-dash-gig-card .nymia-gig-favorite-btn.is-saved {
    color: #ef4444;
    background: rgba(255, 255, 255, 0.9);
}

.nymia-dash-gig-card .nymia-gig-vertical-badge {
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

.nymia-dash-gig-card .nymia-gig-card-dots {
    position: absolute;
    bottom: 8px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 4px;
    z-index: 2;
}

.nymia-dash-gig-card .nymia-gig-card-dots .dot {
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.4);
}

.nymia-dash-gig-card .nymia-gig-card-dots .dot.active {
    background: #ffffff;
    width: 14px;
    border-radius: 4px;
}

.nymia-dash-gig-card .nymia-gig-card-body {
    padding: 16px 18px;
    display: flex;
    flex-direction: column;
    flex: 1;
}

.nymia-dash-gig-card .nymia-gig-specialist-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
}

.nymia-dash-gig-card .nymia-gig-specialist-info {
    display: flex;
    align-items: center;
    gap: 8px;
}

.nymia-dash-gig-card .nymia-gig-specialist-avatar {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    object-fit: cover;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.nymia-dash-gig-card .nymia-gig-specialist-name {
    font-size: 13px;
    font-weight: 600;
    color: #e5e7eb;
}

.nymia-dash-gig-card .nymia-gig-specialist-level {
    font-size: 11px;
    font-weight: 700;
    color: #9ca3af;
    background: rgba(255, 255, 255, 0.06);
    padding: 2px 7px;
    border-radius: 4px;
}

.nymia-dash-gig-card .nymia-gig-title {
    font-size: 14px;
    font-weight: 600;
    color: #f3f4f6;
    margin: 0 0 12px 0;
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    min-height: 38px;
}

.nymia-dash-gig-card .nymia-gig-rating-row {
    margin-bottom: 12px;
}

.nymia-dash-gig-card .nymia-gig-star {
    color: #f59e0b;
    font-size: 14px;
}

.nymia-dash-gig-card .nymia-gig-score {
    font-size: 13px;
    color: #ffffff;
}

.nymia-dash-gig-card .nymia-gig-reviews-count {
    font-size: 12px;
    color: #9ca3af;
}

.nymia-dash-gig-card .nymia-gig-pricing-row {
    display: flex;
    align-items: baseline;
    gap: 6px;
    padding-top: 12px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    margin-bottom: 10px;
}

.nymia-dash-gig-card .nymia-gig-price-label {
    font-size: 12px;
    color: #9ca3af;
    text-transform: uppercase;
    font-weight: 600;
    letter-spacing: 0.5px;
}

.nymia-dash-gig-card .nymia-gig-price-val {
    font-size: 18px;
    font-weight: 800;
    color: #ffffff;
}

.nymia-dash-gig-card .nymia-gig-footer-row {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    color: #9ca3af;
}

.nymia-dash-gig-card .nymia-gig-footer-row svg {
    color: #e67444;
}

/* Modal styles shared with page-services.php */
.nymia-gig-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.75);
    backdrop-filter: blur(6px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 99999;
    padding: 20px;
}

.nymia-gig-modal-box {
    background: #18181f;
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 18px;
    width: 100%;
    max-width: 680px;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.6);
}

.nymia-gig-modal-close {
    position: absolute;
    top: 16px;
    right: 18px;
    background: rgba(255, 255, 255, 0.08);
    border: none;
    border-radius: 50%;
    width: 34px;
    height: 34px;
    color: #fff;
    font-size: 20px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 10;
}

.nymia-modal-hero {
    background: #111116;
    padding: 24px 30px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.nymia-modal-title {
    font-size: 20px;
    font-weight: 700;
    color: #fff;
    margin: 8px 0;
    line-height: 1.35;
}

.nymia-modal-tabs-nav {
    display: flex;
    gap: 8px;
    background: #111116;
    padding: 4px;
    border-radius: 10px;
    margin-bottom: 20px;
}

.nymia-modal-tab-btn {
    flex: 1;
    padding: 10px;
    background: transparent;
    border: none;
    border-radius: 8px;
    color: #9ca3af;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.nymia-modal-tab-btn.active {
    background: #e67444;
    color: #ffffff;
}

.nymia-modal-tier-price-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.nymia-modal-tier-price {
    font-size: 24px;
    font-weight: 800;
    color: #e67444;
}

.nymia-modal-tier-meta {
    display: flex;
    gap: 18px;
    font-size: 13px;
    color: #9ca3af;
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
    font-size: 13px;
    color: #d1d5db;
    margin-bottom: 8px;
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
    flex: 2;
    background: linear-gradient(135deg, #e67444 0%, #c45528 100%);
    color: #fff;
    text-align: center;
    padding: 13px;
    border-radius: 10px;
    font-weight: 700;
    font-size: 14px;
    text-decoration: none;
}

.nymia-modal-btn-chat {
    flex: 1;
    background: #23232c;
    border: 1px solid rgba(255, 255, 255, 0.12);
    color: #fff;
    text-align: center;
    padding: 13px;
    border-radius: 10px;
    font-weight: 600;
    font-size: 13px;
    text-decoration: none;
}

@media (max-width: 768px) {
    .nymia-dash-services-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 14px;
    }
    .nymia-dash-services-viewall-btn {
        width: 100%;
        justify-content: center;
        box-sizing: border-box;
    }
    .nymia-dash-gigs-grid {
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)) !important;
        gap: 16px !important;
    }
}

@media (max-width: 480px) {
    .nymia-dash-gigs-grid {
        grid-template-columns: 1fr !important;
    }
    .nymia-modal-actions {
        flex-direction: column;
    }
    .nymia-modal-btn-order,
    .nymia-modal-btn-chat {
        width: 100%;
        box-sizing: border-box;
    }
    .nymia-modal-hero {
        padding: 18px 20px;
    }
    .nymia-modal-box {
        padding: 18px !important;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const dashCards = document.querySelectorAll('.nymia-dash-gig-card');
    const modalBackdrop = document.getElementById('nymiaDashGigModalBackdrop');
    const modalClose = document.getElementById('nymiaDashGigModalClose');
    const modalBody = document.getElementById('nymiaDashGigModalBody');

    function closeDashModal() {
        if (modalBackdrop) modalBackdrop.style.display = 'none';
        if (history.state && history.state.gig_id) {
            history.pushState(null, '', window.location.pathname);
        }
    }

    if (modalClose && modalBackdrop) {
        modalClose.addEventListener('click', closeDashModal);
    }
    if (modalBackdrop) {
        modalBackdrop.addEventListener('click', (e) => {
            if (e.target === modalBackdrop) closeDashModal();
        });
    }

    window.addEventListener('popstate', function(e) {
        if (!e.state || !e.state.gig_id) {
            if (modalBackdrop) modalBackdrop.style.display = 'none';
        }
    });

    dashCards.forEach(card => {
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

            if (modalBackdrop && modalBody) {
                modalBackdrop.style.display = 'flex';
                modalBody.innerHTML = '<div style="padding: 40px; text-align: center; color: #a0a0a0;">Loading gig details...</div>';

                fetch('<?php echo admin_url("admin-ajax.php"); ?>?action=nymia_get_gig_details&gig_id=' + gigId)
                    .then(r => r.json())
                    .then(res => {
                        if (res && res.success && res.data.gig) {
                            renderDashGigModal(res.data.gig);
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
            } else {
                window.location.href = '<?php echo esc_url($services_page_url); ?>?gig=' + encodeURIComponent(gigId);
            }
        });
    });

    function renderDashGigModal(gig) {
        const stats = gig.stats || { orders: 20, reviews: 15, rating: '4.9' };
        const tiers = gig.pricing_tiers || {};
        const basic = tiers.basic || { name: 'Starter Basic', price: 99, days: 3, revisions: 2, bullets: [] };
        const std   = tiers.standard || { name: 'Standard Pro', price: 249, days: 7, revisions: 4, bullets: [] };
        const prem  = tiers.premium || { name: 'Premium Enterprise', price: 599, days: 14, revisions: 6, bullets: [] };

        let faqsHtml = '';
        if (gig.faqs && gig.faqs.length > 0) {
            faqsHtml = '<div style="margin-top:20px;"><h4 style="margin-bottom:10px; color:#ffffff; font-size:14px;">Frequently Asked Questions</h4>';
            gig.faqs.forEach(f => {
                faqsHtml += `
                    <div style="background:#111116; border:1px solid rgba(255,255,255,0.08); border-radius:8px; padding:10px 12px; margin-bottom:8px;">
                        <strong style="display:block; color:#f3f4f6; margin-bottom:3px; font-size:13px;">${f.q}</strong>
                        <span style="font-size:12px; color:#9ca3af;">${f.a}</span>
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
                <h2 class="nymia-modal-title">${gig.title}</h2>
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

                <div id="modalDashTierContent"></div>

                ${faqsHtml}
            </div>
        `;

        const tierBtns = modalBody.querySelectorAll('.nymia-modal-tab-btn');
        const tierContent = modalBody.querySelector('#modalDashTierContent');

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
                    <h3 style="margin:0; font-size:18px; color:#fff;">${data.name || 'Package'}</h3>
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

        showTier('basic');
    }
});
</script>
