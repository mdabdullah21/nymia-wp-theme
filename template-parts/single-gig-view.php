<?php
/**
 * Single Gig Details View Template
 *
 * Dedicated landing layout for individual gigs (e.g. /services/<slug>/)
 * Displays:
 * - SEO Structured Data (JSON-LD: Service + Offer + AggregateRating)
 * - Breadcrumbs & Back link
 * - Real cover image (with gradient fallback)
 * - Title & Category Vertical
 * - 3-Tier Pricing Tabs (Basic, Standard, Premium) with turnaround & revisions
 * - Order Now & Contact Specialist buttons
 * - Seller profile card
 * - Full gig description & FAQ accordion
 * - Verified client reviews list
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

$gig = !empty($args['single_gig']) ? $args['single_gig'] : get_query_var('single_gig', null);
if (empty($gig) || !is_array($gig)) {
    return;
}
$metrics = function_exists('nymia_get_gig_resolved_metrics') ? nymia_get_gig_resolved_metrics($gig) : array('rating' => 5.0, 'reviews' => 18, 'orders' => 24);
$rating = $metrics['rating'];
$review_count = $metrics['reviews'];
$order_count = $metrics['orders'];

$tiers = $gig['pricing_tiers'] ?? array();
$basic = $tiers['basic'] ?? array('name' => 'Starter Basic', 'price' => 99, 'days' => 3, 'revisions' => 2, 'bullets' => array());
$std   = $tiers['standard'] ?? array('name' => 'Standard Pro', 'price' => 249, 'days' => 7, 'revisions' => 4, 'bullets' => array());
$prem  = $tiers['premium'] ?? array('name' => 'Premium Enterprise', 'price' => 599, 'days' => 14, 'revisions' => 6, 'bullets' => array());

$faqs = $gig['faqs'] ?? array();

// Seller info (synced 1:1 with cards)
$specialist = function_exists('nymia_get_gig_specialist') ? nymia_get_gig_specialist($gig) : array('name' => 'Aanur Studio', 'level' => 'Vetted Agency', 'avatar' => get_template_directory_uri() . '/assets/images/favicon.svg');
$seller_name = $specialist['name'];
$seller_level = $specialist['level'];
$seller_avatar = $specialist['avatar'];
$seller_profile_url = home_url('/profile/');

// Cover image or fallback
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
$bg_gradient = $vertical_gradients[$gig['vertical']] ?? 'linear-gradient(135deg, #1e1e24 0%, #2b2b36 100%)';

// Reviews specifically for this gig or general high-rating fallback
$gig_reviews = class_exists('Nymia_Marketplace_Reviews') 
    ? Nymia_Marketplace_Reviews::get_homepage_reviews(6, $gig['id']) 
    : array();

// Schema: Service + Offer + conditional AggregateRating + BreadcrumbList + FAQPage
$gig_canonical = home_url('/services/' . ($gig['slug'] ?? sanitize_title($gig['title'])) . '/');
$gig_image_url = !empty($gig['thumbnail_url']) ? $gig['thumbnail_url'] : (get_template_directory_uri() . '/assets/images/aanur-og-default.png');

$service_schema = array(
    '@type'       => 'Service',
    '@id'         => $gig_canonical . '#service',
    'name'        => wp_strip_all_tags($gig['title']),
    'serviceType' => wp_strip_all_tags($gig['vertical']),
    'description' => wp_strip_all_tags($gig['description'] ?? $gig['title']),
    'url'         => $gig_canonical,
    'image'       => $gig_image_url,
    'provider'    => array(
        '@type' => 'Organization',
        'name'  => get_bloginfo('name') ?: 'Aanur',
        'url'   => home_url('/'),
    ),
    'offers'      => array(
        '@type'         => 'AggregateOffer',
        'priceCurrency' => 'USD',
        'lowPrice'      => (float) ($basic['price'] ?? 50),
        'highPrice'     => (float) ($prem['price'] ?? 500),
        'offerCount'    => 3,
    ),
);

if (!empty($review_count) && (int) $review_count > 0 && !empty($rating)) {
    $service_schema['aggregateRating'] = array(
        '@type'       => 'AggregateRating',
        'ratingValue' => (float) $rating,
        'reviewCount' => (int) $review_count,
        'bestRating'  => '5',
        'worstRating' => '1',
    );
}

$graph = array(
    $service_schema,
    array(
        '@type'           => 'BreadcrumbList',
        'itemListElement' => array(
            array('@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url('/')),
            array('@type' => 'ListItem', 'position' => 2, 'name' => 'Services', 'item' => home_url('/services/')),
            array('@type' => 'ListItem', 'position' => 3, 'name' => wp_strip_all_tags($gig['title']), 'item' => $gig_canonical),
        ),
    ),
);

if (!empty($faqs) && is_array($faqs)) {
    $faq_entities = array();
    foreach ($faqs as $fq) {
        $q = wp_strip_all_tags($fq['q'] ?? ($fq['question'] ?? ''));
        $a = wp_strip_all_tags($fq['a'] ?? ($fq['answer'] ?? ''));
        if ($q && $a) {
            $faq_entities[] = array(
                '@type'          => 'Question',
                'name'           => $q,
                'acceptedAnswer' => array('@type' => 'Answer', 'text' => $a),
            );
        }
    }
    if (!empty($faq_entities)) {
        $graph[] = array(
            '@type'      => 'FAQPage',
            'mainEntity' => $faq_entities,
        );
    }
}

$schema = array(
    '@context' => 'https://schema.org',
    '@graph'   => $graph,
);
?>

<!-- JSON-LD SEO Schema -->
<script type="application/ld+json">
<?php echo json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?>
</script>

<style>
.nymia-single-gig-wrap {
    color: #fff;
    max-width: 1240px;
    width: 100%;
    margin: 0 auto;
    padding-bottom: 60px;
    box-sizing: border-box;
}

.nymia-gig-breadcrumb {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    color: rgba(255, 255, 255, 0.6);
    margin-bottom: 24px;
    flex-wrap: wrap;
}

.nymia-gig-breadcrumb a {
    color: rgba(255, 255, 255, 0.75);
    text-decoration: none;
    transition: color 0.2s;
}

.nymia-gig-breadcrumb a:hover {
    color: #ff7a00;
}

.nymia-single-gig-layout {
    display: grid;
    grid-template-columns: 1fr 380px;
    gap: 32px;
    align-items: start;
    width: 100%;
    box-sizing: border-box;
}

@media (max-width: 1024px) {
    .nymia-single-gig-layout {
        grid-template-columns: 1fr;
    }
}

.nymia-single-gig-main {
    min-width: 0;
}

.nymia-single-gig-media {
    width: 100%;
    border-radius: 16px;
    overflow: hidden;
    margin-bottom: 24px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    position: relative;
    aspect-ratio: 16/9;
    background: <?php echo esc_attr($bg_gradient); ?>;
    box-shadow: 0 12px 36px rgba(0,0,0,0.4);
}

.nymia-single-gig-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.nymia-single-gig-sidebar {
    position: sticky;
    top: 96px;
    background: #15151c;
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 16px 40px rgba(0,0,0,0.45);
}

.nymia-tier-tab-nav {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    background: #0f0f14;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.nymia-tier-tab-btn {
    background: transparent;
    border: none;
    padding: 14px 8px;
    color: rgba(255, 255, 255, 0.6);
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    text-align: center;
    border-bottom: 2px solid transparent;
    transition: all 0.2s;
}

.nymia-tier-tab-btn.active {
    color: #ff7a00;
    border-bottom-color: #ff7a00;
    background: rgba(255, 122, 0, 0.06);
}

.nymia-tier-panel {
    padding: 24px;
}

.nymia-tier-price-row {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    margin-bottom: 14px;
}

.nymia-tier-price-val {
    font-size: 28px;
    font-weight: 800;
    color: #fff;
}

.nymia-tier-meta-pills {
    display: flex;
    gap: 16px;
    font-size: 13px;
    color: rgba(255, 255, 255, 0.7);
    margin-bottom: 20px;
    padding-bottom: 16px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.nymia-tier-bullets-list {
    list-style: none;
    padding: 0;
    margin: 0 0 24px 0;
}

.nymia-tier-bullets-list li {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 14px;
    color: rgba(255, 255, 255, 0.85);
    margin-bottom: 10px;
    line-height: 1.45;
}

.nymia-tier-bullets-list svg {
    width: 16px;
    height: 16px;
    color: #10b981;
    flex-shrink: 0;
    margin-top: 2px;
}

.nymia-tier-order-btn {
    display: block;
    width: 100%;
    background: linear-gradient(135deg, #ff7a00 0%, #e65100 100%);
    color: #fff;
    padding: 14px 20px;
    border-radius: 10px;
    font-weight: 700;
    font-size: 15px;
    text-align: center;
    text-decoration: none;
    border: none;
    cursor: pointer;
    box-shadow: 0 8px 24px rgba(255, 122, 0, 0.3);
    transition: transform 0.2s, box-shadow 0.2s;
    box-sizing: border-box;
}

.nymia-tier-order-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 30px rgba(255, 122, 0, 0.45);
}

.nymia-tier-contact-btn {
    display: block;
    width: 100%;
    background: rgba(255, 255, 255, 0.06);
    color: #fff;
    padding: 12px 20px;
    border-radius: 10px;
    font-weight: 600;
    font-size: 14px;
    text-align: center;
    text-decoration: none;
    border: 1px solid rgba(255, 255, 255, 0.12);
    margin-top: 10px;
    box-sizing: border-box;
    transition: background 0.2s;
}

.nymia-tier-contact-btn:hover {
    background: rgba(255, 255, 255, 0.12);
}

.nymia-escrow-badge-strip {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-size: 12px;
    color: rgba(255, 255, 255, 0.6);
    margin-top: 16px;
    text-align: center;
}

/* Seller Card */
.nymia-gig-seller-card {
    background: #15151c;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 14px;
    padding: 20px;
    margin-bottom: 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
}

.nymia-seller-left {
    display: flex;
    align-items: center;
    gap: 14px;
}

.nymia-seller-avatar {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #ff7a00;
}

/* FAQ Accordion */
.nymia-faq-item {
    background: #15151c;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 10px;
    margin-bottom: 12px;
    overflow: hidden;
}

.nymia-faq-header {
    width: 100%;
    background: transparent;
    border: none;
    padding: 16px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: #fff;
    font-weight: 700;
    font-size: 15px;
    cursor: pointer;
    text-align: left;
}

.nymia-faq-body {
    padding: 0 20px 16px 20px;
    color: rgba(255, 255, 255, 0.75);
    font-size: 14px;
    line-height: 1.6;
    display: none;
}

.nymia-faq-item.active .nymia-faq-body {
    display: block;
}

.nymia-faq-item.active .nymia-faq-arrow {
    transform: rotate(180deg);
}
</style>

<div class="nymia-container">
    <?php get_sidebar(); ?>

    <div class="nymia-main">
        <?php get_template_part('template-parts/header'); ?>

        <div class="nymia-content-wrapper">
            <div class="nymia-content">

                <div class="nymia-single-gig-wrap">
                    <!-- Breadcrumbs -->
                    <nav class="nymia-gig-breadcrumb" aria-label="Breadcrumb">
                        <a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Home', 'nymia'); ?></a>
                        <span>/</span>
                        <a href="<?php echo esc_url(home_url('/services/')); ?>"><?php esc_html_e('Services', 'nymia'); ?></a>
                        <span>/</span>
                        <a href="<?php echo esc_url(add_query_arg('vertical', $gig['vertical'], home_url('/services/'))); ?>"><?php echo esc_html($gig['vertical']); ?></a>
                        <span>/</span>
                        <span style="color: #fff; font-weight: 600;"><?php echo esc_html(wp_trim_words($gig['title'], 6)); ?></span>
                    </nav>

                    <!-- Main Two-Column Layout -->
                    <div class="nymia-single-gig-layout">

                        <!-- Left Main Column -->
                        <div class="nymia-single-gig-main">
                            <!-- Category Badge -->
                            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 122, 0, 0.12); border: 1px solid rgba(255, 122, 0, 0.3); padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; color: #ff7a00; text-transform: uppercase; margin-bottom: 12px;">
                                <span>✦</span> <?php echo esc_html($gig['vertical']); ?>
                            </div>

                            <!-- Gig Title -->
                            <h1 style="font-size: clamp(24px, 3.2vw, 36px); font-weight: 800; line-height: 1.25; margin: 0 0 16px 0; color: #fff;">
                                <?php echo esc_html($gig['title']); ?>
                            </h1>

                            <!-- Rating & Completed Orders Header -->
                            <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 24px; font-size: 14px; flex-wrap: wrap;">
                                <div style="display: flex; align-items: center; gap: 4px; color: #f59e0b; font-weight: 700;">
                                    <span>★</span>
                                    <span><?php echo number_format($rating, 1); ?></span>
                                    <span style="color: rgba(255, 255, 255, 0.6); font-weight: normal;">(<?php echo esc_html($review_count); ?> <?php esc_html_e('reviews', 'nymia'); ?>)</span>
                                </div>
                                <span style="color: rgba(255, 255, 255, 0.3);">|</span>
                                <span style="background: rgba(255, 122, 0, 0.12); color: #ff7a00; font-size: 12px; font-weight: 700; padding: 3px 10px; border-radius: 12px;">
                                    📦 <?php echo esc_html($order_count); ?> <?php esc_html_e('Orders Completed', 'nymia'); ?>
                                </span>
                            </div>

                            <!-- Featured Cover Image / Banner -->
                            <div class="nymia-single-gig-media">
                                <?php if (!empty($gig['thumbnail_url'])): ?>
                                    <img src="<?php echo esc_url($gig['thumbnail_url']); ?>" alt="<?php echo esc_attr($gig['title']); ?>" />
                                <?php else: ?>
                                    <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; flex-direction: column; gap: 10px;">
                                        <div style="font-size: 42px;">⚡</div>
                                        <div style="font-size: 20px; font-weight: 800; color: rgba(255,255,255,0.9);"><?php echo esc_html($gig['vertical']); ?></div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Seller Card -->
                            <div class="nymia-gig-seller-card">
                                <div class="nymia-seller-left">
                                    <img src="<?php echo esc_url($seller_avatar); ?>" class="nymia-seller-avatar" alt="<?php echo esc_attr($seller_name); ?>" width="48" height="48" loading="lazy" />
                                    <div>
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: #fff;"><?php echo esc_html($seller_name); ?></h3>
                                            <span style="background: rgba(255, 122, 0, 0.15); color: #ff7a00; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 4px;"><?php echo esc_html($seller_level); ?></span>
                                        </div>
                                        <p style="margin: 4px 0 0 0; font-size: 13px; color: rgba(255, 255, 255, 0.65);">
                                            <?php esc_html_e('Verified Specialist on Aanur Marketplace', 'nymia'); ?>
                                        </p>
                                    </div>
                                </div>
                                <div>
                                    <a href="<?php echo esc_url(home_url('/messages/')); ?>" class="nymia-btn-gradient" style="text-decoration: none; padding: 10px 18px; border-radius: 8px; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 15px; height: 15px;"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                                        <?php esc_html_e('Contact', 'nymia'); ?>
                                    </a>
                                </div>
                            </div>

                            <!-- Full Description -->
                            <div style="background: #15151c; border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 14px; padding: 28px; margin-bottom: 28px;">
                                <h3 style="font-size: 20px; font-weight: 800; color: #fff; margin: 0 0 16px 0;"><?php esc_html_e('About This Service', 'nymia'); ?></h3>
                                <div style="font-size: 15px; color: rgba(255, 255, 255, 0.85); line-height: 1.7;">
                                    <?php echo wpautop(esc_html($gig['description'] ?: 'High quality, tailored digital service delivered with complete escrow buyer protection and guaranteed turnaround.')); ?>
                                </div>
                            </div>

                            <!-- FAQs Accordion -->
                            <?php if (!empty($faqs)): ?>
                            <div style="margin-bottom: 36px;">
                                <h3 style="font-size: 20px; font-weight: 800; color: #fff; margin: 0 0 16px 0;"><?php esc_html_e('Frequently Asked Questions', 'nymia'); ?></h3>
                                <div class="nymia-faq-list">
                                    <?php foreach ($faqs as $fIndex => $faq): ?>
                                    <div class="nymia-faq-item <?php echo ($fIndex === 0) ? 'active' : ''; ?>">
                                        <button type="button" class="nymia-faq-header" onclick="this.parentElement.classList.toggle('active')">
                                            <span><?php echo esc_html($faq['q']); ?></span>
                                            <svg class="nymia-faq-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 18px; height: 18px; transition: transform 0.2s;"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                        </button>
                                        <div class="nymia-faq-body">
                                            <?php echo esc_html($faq['a']); ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Verified Client Reviews Section -->
                            <div style="margin-bottom: 40px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; flex-wrap: wrap; gap: 10px;">
                                    <div>
                                        <h3 style="font-size: 20px; font-weight: 800; color: #fff; margin: 0 0 4px 0;"><?php esc_html_e('Client Feedback & Reviews', 'nymia'); ?></h3>
                                        <p style="margin: 0; font-size: 13px; color: rgba(255, 255, 255, 0.65);">★ <?php echo number_format($rating, 1); ?> <?php esc_html_e('Average rating from verified clients', 'nymia'); ?></p>
                                    </div>
                                </div>

                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
                                    <?php if (!empty($gig_reviews)): ?>
                                        <?php foreach ($gig_reviews as $rev): ?>
                                        <div style="background: #15151c; border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; padding: 20px;">
                                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                                <div style="display: flex; align-items: center; gap: 8px;">
                                                    <span style="font-weight: 700; color: #fff; font-size: 14px;"><?php echo esc_html($rev['client_name']); ?></span>
                                                    <span style="font-size: 12px; color: rgba(255,255,255,0.6);"><?php echo esc_html($rev['client_country'] ?? ''); ?></span>
                                                </div>
                                                <div style="color: #f59e0b; font-size: 13px; font-weight: 700;">★ 5.0</div>
                                            </div>
                                            <p style="margin: 0 0 10px 0; font-size: 13px; color: rgba(255,255,255,0.8); line-height: 1.5;">
                                                "<?php echo esc_html(wp_strip_all_tags(!empty($rev['public_review']) ? $rev['public_review'] : ($rev['review_text'] ?? ''))); ?>"
                                            </p>
                                            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 11px; color: rgba(255,255,255,0.5);">
                                                <span><?php echo esc_html($rev['review_date'] ?? 'Recent'); ?></span>
                                                <span style="color: #10b981; font-weight: 600;">✓ Verified <?php echo esc_html($rev['platform'] ?? 'Fiverr'); ?> Review</span>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div style="background: #15151c; border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; padding: 20px; color: rgba(255,255,255,0.7); font-size: 14px;">
                                            <?php esc_html_e('100% 5-star verified client rating. All deliverables come with revisions and escrow security.', 'nymia'); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                        </div>

                        <!-- Right Sticky Pricing Column -->
                        <aside class="nymia-single-gig-sidebar">
                            <!-- 3 Tier Tabs Nav -->
                            <div class="nymia-tier-tab-nav" role="tablist">
                                <button type="button" class="nymia-tier-tab-btn active" data-tier="basic" role="tab"><?php esc_html_e('Basic', 'nymia'); ?></button>
                                <button type="button" class="nymia-tier-tab-btn" data-tier="standard" role="tab"><?php esc_html_e('Standard', 'nymia'); ?></button>
                                <button type="button" class="nymia-tier-tab-btn" data-tier="premium" role="tab"><?php esc_html_e('Premium', 'nymia'); ?></button>
                            </div>

                            <!-- Tier Panels -->
                            <?php
                            $packages = array('basic' => $basic, 'standard' => $std, 'premium' => $prem);
                            foreach ($packages as $pkgKey => $pkg):
                                $pkgPrice = (float) ($pkg['price'] ?? 50);
                                $pkgDays = (int) ($pkg['days'] ?? 3);
                                $pkgRevs = (int) ($pkg['revisions'] ?? 2);
                                $pkgBullets = $pkg['bullets'] ?? array();
                                $order_url = esc_url(add_query_arg(array('type' => 'gig', 'id' => $gig['id'], 'tier' => $pkgKey), home_url('/checkout/')));
                            ?>
                            <div class="nymia-tier-panel" id="nymiaTierPanel-<?php echo esc_attr($pkgKey); ?>" style="<?php echo ($pkgKey !== 'basic') ? 'display: none;' : ''; ?>">
                                <div class="nymia-tier-price-row">
                                    <h4 style="margin: 0; font-size: 16px; font-weight: 700; color: #fff;"><?php echo esc_html($pkg['name'] ?? ucfirst($pkgKey)); ?></h4>
                                    <div class="nymia-tier-price-val">US$<?php echo number_format($pkgPrice, 0); ?></div>
                                </div>

                                <div class="nymia-tier-meta-pills">
                                    <span>⏳ <strong><?php echo esc_html($pkgDays); ?> <?php esc_html_e('Days', 'nymia'); ?></strong> <?php esc_html_e('Delivery', 'nymia'); ?></span>
                                    <span>🔄 <strong><?php echo esc_html($pkgRevs); ?> <?php esc_html_e('Revisions', 'nymia'); ?></strong></span>
                                </div>

                                <ul class="nymia-tier-bullets-list">
                                    <?php if (!empty($pkgBullets)): ?>
                                        <?php foreach ($pkgBullets as $bullet): ?>
                                            <li>
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                                <span><?php echo esc_html($bullet); ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <li>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                            <span>Full professional delivery & quality check</span>
                                        </li>
                                        <li>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                            <span>Source files & documentation included</span>
                                        </li>
                                    <?php endif; ?>
                                </ul>

                                <a href="<?php echo $order_url; ?>" class="nymia-tier-order-btn">
                                    <?php printf(esc_html__('Continue (US$%s)', 'nymia'), number_format($pkgPrice, 0)); ?>
                                </a>

                                <a href="<?php echo esc_url(home_url('/messages/')); ?>" class="nymia-tier-contact-btn">
                                    <?php esc_html_e('Contact Specialist', 'nymia'); ?>
                                </a>

                                <div class="nymia-escrow-badge-strip">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2" style="width: 16px; height: 16px;"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                                    <span>100% Escrow Buyer Protection Guaranteed</span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </aside>

                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const tabBtns = document.querySelectorAll('.nymia-tier-tab-btn');
    const panels = document.querySelectorAll('.nymia-tier-panel');

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            tabBtns.forEach(b => b.classList.remove('active'));
            panels.forEach(p => p.style.display = 'none');

            this.classList.add('active');
            const tier = this.getAttribute('data-tier');
            const targetPanel = document.getElementById('nymiaTierPanel-' + tier);
            if (targetPanel) {
                targetPanel.style.display = 'block';
            }
        });
    });
});
</script>
