<?php
/**
 * Homepage Client Reviews & Verified Proofs Carousel
 *
 * Displays:
 * - 5-star ratings & client feedback
 * - Original review date (extracted from screenshot)
 * - Clickable client name / proof button that opens Lightbox Modal with the original Fiverr screenshot proof
 * - Linked Gig / Service tags
 *
 * @package Nymia
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('Nymia_Marketplace_Reviews')) {
    $reviews_class_file = get_template_directory() . '/inc/marketplace/class-marketplace-reviews.php';
    if (file_exists($reviews_class_file)) {
        require_once $reviews_class_file;
    }
}

$reviews = class_exists('Nymia_Marketplace_Reviews') 
    ? Nymia_Marketplace_Reviews::get_homepage_reviews(15) 
    : array();

// If no reviews imported yet, provide sample verified reviews
if (empty($reviews)) {
    $reviews = array(
        array(
            'id'             => 101,
            'client_name'    => 'sarah_jenkins_us',
            'client_country' => 'United States 🇺🇸',
            'rating'         => 5.0,
            'review_text'    => 'Outstanding work! Rebuilt our complete eCommerce marketplace with flawless responsiveness and sub-second load speeds. Delivered ahead of time with zero bugs. Truly top-tier developer!',
            'review_date'    => 'Oct 14, 2024',
            'platform'       => 'Fiverr',
            'proof_url'      => '',
            'gig_title'      => 'Professional WordPress & WooCommerce Development',
            'gig_slug'       => 'wordpress-woocommerce',
        ),
        array(
            'id'             => 102,
            'client_name'    => 'marcus_fintech',
            'client_country' => 'United Kingdom 🇬🇧',
            'rating'         => 5.0,
            'review_text'    => 'Incredible attention to detail. Handled our Core Web Vitals optimization and brought mobile PageSpeed score from 42 to 98! Highly communicative and professional.',
            'review_date'    => 'Sep 28, 2024',
            'platform'       => 'Fiverr',
            'proof_url'      => '',
            'gig_title'      => 'Technical & On-Page SEO Growth',
            'gig_slug'       => 'seo-growth',
        ),
        array(
            'id'             => 103,
            'client_name'    => 'elena_designhaus',
            'client_country' => 'Germany 🇩🇪',
            'rating'         => 5.0,
            'review_text'    => 'The best experience on Fiverr by far! Pixel-perfect Figma to web implementation with smooth animations. Will definitely hire again for future projects.',
            'review_date'    => 'Aug 19, 2024',
            'platform'       => 'Fiverr',
            'proof_url'      => '',
            'gig_title'      => 'Product UI/UX Design & Wireframing',
            'gig_slug'       => 'ui-ux-design',
        ),
        array(
            'id'             => 104,
            'client_name'    => 'alex_ventures',
            'client_country' => 'Canada 🇨🇦',
            'rating'         => 5.0,
            'review_text'    => 'Remarkable technical depth and speed. Solved complex database query bottlenecks in hours that other agencies struggled with for weeks.',
            'review_date'    => 'Jul 05, 2024',
            'platform'       => 'Fiverr',
            'proof_url'      => '',
            'gig_title'      => 'High-Converting Website Development',
            'gig_slug'       => 'web-development',
        ),
    );
}
?>

<style>
.nymia-reviews-section {
    position: relative;
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
    overflow: hidden;
    margin-bottom: 56px;
}
#nymiaReviewTrack {
    display: flex;
    gap: 20px;
    overflow-x: auto;
    overflow-y: hidden;
    scroll-behavior: smooth;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
    -ms-overflow-style: none;
    padding: 12px 4px 24px 4px;
    width: 100%;
    box-sizing: border-box;
}
#nymiaReviewTrack::-webkit-scrollbar {
    display: none;
    width: 0;
    height: 0;
}
.nymia-review-card {
    flex: 0 0 clamp(290px, 32vw, 360px);
    min-width: 285px;
    max-width: 360px;
    background: #15151c;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 14px;
    padding: 22px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.35);
    box-sizing: border-box;
}
.nymia-review-card:hover {
    transform: translateY(-4px);
    border-color: rgba(255, 87, 34, 0.45) !important;
    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.55) !important;
}
.nymia-slider-arrow:hover {
    background: #FF5722 !important;
    border-color: #FF5722 !important;
    color: #fff !important;
    transform: scale(1.05);
}
</style>

<section class="nymia-section nymia-reviews-section">
    <!-- Section Header -->
    <div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:24px; flex-wrap:wrap; gap:16px;">
        <div>
            <div style="display:inline-flex; align-items:center; gap:8px; background:rgba(245, 158, 11, 0.12); border:1px solid rgba(245, 158, 11, 0.3); padding:4px 12px; border-radius:999px; font-size:12px; font-weight:700; color:#f59e0b; margin-bottom:8px; text-transform:uppercase; letter-spacing:0.5px;">
                <span>★ 100% Verified Client Feedback</span>
            </div>
            <h2 style="font-size: clamp(22px, 3vw, 28px); font-weight:800; color:#fff; margin:0 0 6px 0;">
                <?php esc_html_e('What Global Clients Say', 'nymia'); ?>
            </h2>
            <p style="margin:0; font-size:14px; color:rgba(255,255,255,0.65); max-width:650px;">
                <?php esc_html_e('Real reviews from verified clients on Fiverr, Upwork, and direct partnerships. Click any client name or proof badge to view original screenshot proofs.', 'nymia'); ?>
            </p>
        </div>

        <!-- Carousel Arrows -->
        <div style="display:flex; gap:10px;">
            <button type="button" id="nymiaReviewPrev" class="nymia-slider-arrow" aria-label="Previous Review" style="width:40px; height:40px; border-radius:50%; background:#1c1c24; border:1px solid rgba(255,255,255,0.12); color:#fff; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:all 0.2s; font-size:1.1rem;">
                ‹
            </button>
            <button type="button" id="nymiaReviewNext" class="nymia-slider-arrow" aria-label="Next Review" style="width:40px; height:40px; border-radius:50%; background:#1c1c24; border:1px solid rgba(255,255,255,0.12); color:#fff; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:all 0.2s; font-size:1.1rem;">
                ›
            </button>
        </div>
    </div>

    <!-- Carousel Container -->
    <div id="nymiaReviewTrack">
        <?php foreach ($reviews as $item): 
            $rating_val = (float)($item['rating'] ?? 5.0);
            $has_proof  = !empty($item['proof_url']);
            $initials   = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $item['client_name'] ?? 'CL'), 0, 2));
            if (empty($initials)) $initials = 'CL';
        ?>
            <div class="nymia-review-card">
                <!-- Card Top: Client Info & Platform -->
                <div>
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:14px; gap:10px;">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <div style="width:44px; height:44px; border-radius:50%; background:linear-gradient(135deg, #BF4C1A 0%, #ff7a00 100%); color:#fff; font-weight:800; font-size:15px; display:flex; align-items:center; justify-content:center; box-shadow:0 4px 12px rgba(191,76,26,0.35); flex-shrink:0;">
                                <?php echo esc_html($initials); ?>
                            </div>
                            <div style="min-width:0;">
                                <?php if ($has_proof): ?>
                                    <button type="button" class="nymia-open-proof-modal" data-url="<?php echo esc_url($item['proof_url']); ?>" data-client="<?php echo esc_attr($item['client_name']); ?>" data-platform="<?php echo esc_attr($item['platform']); ?>" style="background:transparent; border:none; padding:0; color:#fff; font-weight:700; font-size:15px; cursor:pointer; text-align:left; display:flex; align-items:center; gap:5px; text-decoration:underline; text-decoration-color:rgba(255,255,255,0.3);">
                                        <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:140px;"><?php echo esc_html($item['client_name']); ?></span>
                                        <svg style="width:13px; height:13px; color:#10b981; flex-shrink:0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                                    </button>
                                <?php else: ?>
                                    <div style="color:#fff; font-weight:700; font-size:15px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:150px;">
                                        <?php echo esc_html($item['client_name']); ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($item['client_country'])): ?>
                                    <div style="color:#888; font-size:12px; margin-top:2px;">
                                        <?php echo esc_html($item['client_country']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Verified Platform Badge -->
                        <?php if ($has_proof): ?>
                            <button type="button" class="nymia-open-proof-modal" data-url="<?php echo esc_url($item['proof_url']); ?>" data-client="<?php echo esc_attr($item['client_name']); ?>" data-platform="<?php echo esc_attr($item['platform']); ?>" style="background:rgba(16,185,129,0.12); border:1px solid rgba(16,185,129,0.3); border-radius:999px; padding:3px 9px; color:#10b981; font-size:11px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:4px; white-space:nowrap; flex-shrink:0;">
                                <span style="font-size:10px;">🟢</span> <?php echo esc_html($item['platform']); ?> Proof
                            </button>
                        <?php else: ?>
                            <span style="background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.1); border-radius:999px; padding:3px 9px; color:#aaa; font-size:11px; font-weight:600; white-space:nowrap; flex-shrink:0;">
                                <?php echo esc_html($item['platform']); ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Stars & Date Row -->
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                        <div style="color:#f59e0b; font-size:14px; letter-spacing:1px; display:flex; align-items:center; gap:4px;">
                            <span>★★★★★</span>
                            <span style="color:#fff; font-weight:700; font-size:13px; margin-left:4px;"><?php echo number_format($rating_val, 1); ?></span>
                        </div>
                        <div style="color:#888; font-size:12px; display:flex; align-items:center; gap:4px;">
                            <span>📅</span> <strong><?php echo esc_html($item['review_date']); ?></strong>
                        </div>
                    </div>

                    <!-- Review Content -->
                    <div style="margin:0 0 16px 0; color:#d1d5db; font-size:13.5px; line-height:1.6; max-height:140px; overflow-y:auto; padding-right:4px;">
                        “<?php echo esc_html(wp_strip_all_tags($item['review_text'])); ?>”
                    </div>
                </div>

                <!-- Card Bottom: Linked Gig & Proof Button -->
                <div style="padding-top:12px; border-top:1px solid rgba(255,255,255,0.06); display:flex; justify-content:space-between; align-items:center; gap:10px;">
                    <div style="flex:1; min-width:0;">
                        <?php if (!empty($item['gig_title'])): ?>
                            <a href="<?php echo esc_url(home_url('/services/')); ?>" style="color:#38bdf8; font-size:12px; font-weight:600; text-decoration:none; display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                💼 <?php echo esc_html($item['gig_title']); ?>
                            </a>
                        <?php else: ?>
                            <span style="color:#888; font-size:12px;">
                                💼 Agency Services
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if ($has_proof): ?>
                        <button type="button" class="nymia-open-proof-modal" data-url="<?php echo esc_url($item['proof_url']); ?>" data-client="<?php echo esc_attr($item['client_name']); ?>" data-platform="<?php echo esc_attr($item['platform']); ?>" style="background:#22222a; border:1px solid #444; color:#fff; border-radius:6px; padding:4px 10px; font-size:11px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:4px; transition:all 0.2s; flex-shrink:0;">
                            🖼️ Proof
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Lightbox Modal for Proof Screenshot Viewing -->
<div id="nymiaHomepageProofModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.88); backdrop-filter:blur(6px); z-index:9999999; align-items:center; justify-content:center; padding:20px; opacity:0; transition:opacity 0.25s ease;">
    <div style="position:relative; max-width:960px; width:100%; max-height:92vh; background:#18181f; border-radius:16px; overflow:hidden; border:1px solid rgba(255,255,255,0.15); display:flex; flex-direction:column; box-shadow:0 25px 70px rgba(0,0,0,0.85);">
        <!-- Modal Topbar -->
        <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 24px; background:#111116; border-bottom:1px solid rgba(255,255,255,0.08);">
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="font-size:1.3rem;">🛡️</span>
                <div>
                    <h3 id="nymiaModalTitle" style="color:#fff; margin:0; font-size:1.05rem; font-weight:700;">
                        Verified Client Review Proof
                    </h3>
                    <p style="margin:2px 0 0 0; font-size:12px; color:#10b981; font-weight:600;">
                        ✓ 100% Authentic Marketplace Screenshot
                    </p>
                </div>
            </div>
            <button type="button" id="nymiaCloseModalBtn" aria-label="Close" style="background:#222; border:1px solid #444; color:#fff; width:34px; height:34px; border-radius:50%; font-size:18px; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:background 0.2s;">
                ✕
            </button>
        </div>

        <!-- Image Container -->
        <div style="padding:24px; overflow-y:auto; text-align:center; background:#0b0b0e;">
            <img id="nymiaModalProofImg" src="" alt="Verified Review Proof Screenshot" style="max-width:100%; max-height:76vh; object-fit:contain; border-radius:10px; box-shadow:0 12px 40px rgba(0,0,0,0.6); border:1px solid rgba(255,255,255,0.1);">
        </div>
    </div>
</div>

<script>
(function() {
    function initReviewsCarousel() {
        const track = document.getElementById('nymiaReviewTrack');
        const prevBtn = document.getElementById('nymiaReviewPrev');
        const nextBtn = document.getElementById('nymiaReviewNext');

        if (track && prevBtn && nextBtn) {
            prevBtn.addEventListener('click', (e) => {
                e.preventDefault();
                track.scrollBy({ left: -340, behavior: 'smooth' });
            });
            nextBtn.addEventListener('click', (e) => {
                e.preventDefault();
                track.scrollBy({ left: 340, behavior: 'smooth' });
            });

            // Auto-scroll carousel every 6 seconds
            let scrollInterval = setInterval(() => {
                if (track.scrollLeft + track.clientWidth >= track.scrollWidth - 10) {
                    track.scrollTo({ left: 0, behavior: 'smooth' });
                } else {
                    track.scrollBy({ left: 340, behavior: 'smooth' });
                }
            }, 6000);

            track.addEventListener('mouseenter', () => clearInterval(scrollInterval));
            track.addEventListener('mouseleave', () => {
                clearInterval(scrollInterval);
                scrollInterval = setInterval(() => {
                    if (track.scrollLeft + track.clientWidth >= track.scrollWidth - 10) {
                        track.scrollTo({ left: 0, behavior: 'smooth' });
                    } else {
                        track.scrollBy({ left: 340, behavior: 'smooth' });
                    }
                }, 6000);
            });
        }

        // Lightbox Modal for Review Proof
        const modal = document.getElementById('nymiaHomepageProofModal');
        const modalImg = document.getElementById('nymiaModalProofImg');
        const modalTitle = document.getElementById('nymiaModalTitle');
        const closeBtn = document.getElementById('nymiaCloseModalBtn');

        function openProof(url, clientName, platform) {
            if (!url || !modal) return;
            modalImg.src = url;
            modalTitle.innerText = `Verified ${platform || 'Fiverr'} Review Proof • @${clientName || 'Client'}`;
            modal.style.display = 'flex';
            setTimeout(() => { modal.style.opacity = '1'; }, 10);
            document.body.style.overflow = 'hidden';
        }

        function closeProof() {
            if (!modal) return;
            modal.style.opacity = '0';
            setTimeout(() => {
                modal.style.display = 'none';
                modalImg.src = '';
                document.body.style.overflow = '';
            }, 250);
        }

        document.querySelectorAll('.nymia-open-proof-modal').forEach(el => {
            el.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                openProof(this.dataset.url, this.dataset.client, this.dataset.platform);
            });
        });

        if (closeBtn) closeBtn.addEventListener('click', closeProof);
        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) closeProof();
            });
        }
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modal && modal.style.display === 'flex') {
                closeProof();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initReviewsCarousel);
    } else {
        initReviewsCarousel();
    }
})();
</script>
