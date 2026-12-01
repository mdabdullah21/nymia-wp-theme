<?php
/**
 * ========================================
 * NYMIA THEME - MARKETPLACE LANDING PAGE (Logged-out visitors)
 * ========================================
 * High-converting, professional freelance marketplace landing page:
 * - Hero banner with live search and trust metrics
 * - Featured Gigs showcase (Fiverr/Upwork style cards + 3-tier modal)
 * - Category discovery grid
 * - How It Works workflow
 * - Value proposition & escrow safety
 * - Call-to-action to browse services or sign in
 * 
 * @package Nymia_Marketplace
 * @version 4.0.3
 */

if (!defined('ABSPATH')) {
    exit;
}

$login_url = function_exists('nymia_get_login_url') ? nymia_get_login_url() : home_url('/login/');
$services_url = home_url('/services/');
?>

<style>
.nymia-landing-marketplace {
    color: #fff;
    max-width: 1360px;
    width: 100%;
    margin: 0 auto;
    padding-bottom: 60px;
    box-sizing: border-box;
    min-width: 0;
}
.nymia-hero-marketplace {
    width: 100%;
    box-sizing: border-box;
    min-width: 0;
}
.nymia-hero-trust-strip {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
    margin-top: 36px;
    padding-top: 24px;
    border-top: 1px solid rgba(255,255,255,0.1);
    width: 100%;
    box-sizing: border-box;
}
.nymia-landing-cat-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
    width: 100%;
    box-sizing: border-box;
}
.nymia-how-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 24px;
    width: 100%;
    box-sizing: border-box;
}
@media (max-width: 768px) {
    .nymia-hero-trust-strip {
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 12px !important;
    }
    .nymia-landing-cat-grid {
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 10px !important;
    }
    .nymia-landing-cat-card {
        padding: 16px 12px !important;
    }
    .nymia-how-grid {
        grid-template-columns: 1fr !important;
        gap: 16px !important;
    }
}
@media (max-width: 480px) {
    .nymia-hero-marketplace {
        padding: 28px 18px !important;
    }
    .nymia-hero-trust-strip {
        grid-template-columns: 1fr !important;
    }
}
</style>

<div class="nymia-landing-marketplace">

    <!-- ======================================== -->
    <!-- 1. HERO MARKETPLACE BANNER -->
    <!-- ======================================== -->
    <section class="nymia-hero-marketplace" style="background: linear-gradient(135deg, rgba(255, 87, 34, 0.16) 0%, rgba(20, 20, 20, 0.95) 60%, rgba(10, 10, 10, 1) 100%); border: 1px solid rgba(255, 87, 34, 0.25); border-radius: 18px; padding: 48px 36px; margin-bottom: 36px; position: relative; overflow: hidden; box-shadow: 0 20px 50px rgba(0,0,0,0.4);">
        <div style="position: absolute; right: -60px; top: -60px; width: 320px; height: 320px; background: radial-gradient(circle, rgba(255,87,34,0.22) 0%, transparent 70%); filter: blur(40px); pointer-events: none;"></div>

        <div style="max-width: 820px; position: relative; z-index: 2;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 87, 34, 0.15); border: 1px solid rgba(255, 87, 34, 0.35); padding: 6px 14px; border-radius: 30px; font-size: 13px; font-weight: 700; color: #FF7043; text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 16px;">
                <span style="display: inline-block; width: 8px; height: 8px; background: #FF5722; border-radius: 50%; box-shadow: 0 0 8px #FF5722;"></span>
                <?php esc_html_e('Vetted Freelance Marketplace', 'nymia'); ?>
            </div>

            <h1 style="font-size: clamp(28px, 4.2vw, 46px); font-weight: 800; line-height: 1.15; margin: 0 0 16px 0; color: #ffffff; letter-spacing: -0.5px;">
                <?php esc_html_e('Hire Top Talent for Web, Design, and Digital Solutions', 'nymia'); ?>
            </h1>

            <p style="font-size: clamp(15px, 1.6vw, 17px); color: rgba(255, 255, 255, 0.75); line-height: 1.55; margin: 0 0 28px 0; max-width: 720px;">
                <?php esc_html_e('Browse verified gigs, review 3-tier pricing packages, receive custom proposals, and order with 100% escrow buyer protection.', 'nymia'); ?>
            </p>

            <!-- Live Search Bar -->
            <form action="<?php echo esc_url($services_url); ?>" method="get" class="nymia-hero-search-form" style="display: flex; gap: 10px; max-width: 640px; margin-bottom: 20px; background: rgba(18, 18, 18, 0.95); padding: 6px 6px 6px 16px; border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.16); box-shadow: 0 8px 24px rgba(0,0,0,0.35);">
                <div style="display: flex; align-items: center; gap: 10px; flex: 1;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.45)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 20px; height: 20px; flex-shrink: 0;">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" name="q" placeholder="<?php esc_attr_e('Search services (e.g. WordPress, Speed Optimization, UI/UX)...', 'nymia'); ?>" style="width: 100%; background: transparent; border: none; outline: none; color: #fff; font-size: 14px;" />
                </div>
                <button type="submit" class="nymia-btn-gradient" style="padding: 12px 24px; border-radius: 8px; font-weight: 700; border: none; cursor: pointer; color: #fff; font-size: 14px; white-space: nowrap;">
                    <?php esc_html_e('Find Services', 'nymia'); ?>
                </button>
            </form>

            <!-- Quick Keyword Tags -->
            <div class="nymia-hero-tags-row" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-size: 13px; color: rgba(255,255,255,0.6);">
                <span style="font-weight: 600; color: rgba(255,255,255,0.85);"><?php esc_html_e('Popular:', 'nymia'); ?></span>
                <a href="<?php echo esc_url(add_query_arg('vertical', 'WordPress', $services_url)); ?>" style="color: #fff; background: rgba(255,255,255,0.08); padding: 4px 10px; border-radius: 6px; text-decoration: none; border: 1px solid rgba(255,255,255,0.12); font-size: 12px;">WordPress</a>
                <a href="<?php echo esc_url(add_query_arg('vertical', 'Speed Optimization', $services_url)); ?>" style="color: #fff; background: rgba(255,255,255,0.08); padding: 4px 10px; border-radius: 6px; text-decoration: none; border: 1px solid rgba(255,255,255,0.12); font-size: 12px;">Speed Optimization</a>
                <a href="<?php echo esc_url(add_query_arg('vertical', 'Website Development', $services_url)); ?>" style="color: #fff; background: rgba(255,255,255,0.08); padding: 4px 10px; border-radius: 6px; text-decoration: none; border: 1px solid rgba(255,255,255,0.12); font-size: 12px;">Web Development</a>
                <a href="<?php echo esc_url(add_query_arg('vertical', 'UI/UX Design', $services_url)); ?>" style="color: #fff; background: rgba(255,255,255,0.08); padding: 4px 10px; border-radius: 6px; text-decoration: none; border: 1px solid rgba(255,255,255,0.12); font-size: 12px;">UI/UX Design</a>
            </div>
        </div>

        <!-- Trust Badges Strip -->
        <div class="nymia-hero-trust-strip" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-top: 36px; padding-top: 24px; border-top: 1px solid rgba(255,255,255,0.1);">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(255,87,34,0.15); display: flex; align-items: center; justify-content: center; color: #FF5722;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 18px; height: 18px;"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                </div>
                <div>
                    <h4 style="margin: 0; font-size: 13px; font-weight: 700; color: #fff;"><?php esc_html_e('Escrow Protection', 'nymia'); ?></h4>
                    <p style="margin: 0; font-size: 12px; color: rgba(255,255,255,0.6);"><?php esc_html_e('Funds safe till approved', 'nymia'); ?></p>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(255,87,34,0.15); display: flex; align-items: center; justify-content: center; color: #FF5722;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 18px; height: 18px;"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                </div>
                <div>
                    <h4 style="margin: 0; font-size: 13px; font-weight: 700; color: #fff;"><?php esc_html_e('Fast Turnaround', 'nymia'); ?></h4>
                    <p style="margin: 0; font-size: 12px; color: rgba(255,255,255,0.6);"><?php esc_html_e('On-time guaranteed delivery', 'nymia'); ?></p>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(255,87,34,0.15); display: flex; align-items: center; justify-content: center; color: #FF5722;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 18px; height: 18px;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                </div>
                <div>
                    <h4 style="margin: 0; font-size: 13px; font-weight: 700; color: #fff;"><?php esc_html_e('Quality Assured', 'nymia'); ?></h4>
                    <p style="margin: 0; font-size: 12px; color: rgba(255,255,255,0.6);"><?php esc_html_e('Ratings & verified reviews', 'nymia'); ?></p>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(255,87,34,0.15); display: flex; align-items: center; justify-content: center; color: #FF5722;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 18px; height: 18px;"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                </div>
                <div>
                    <h4 style="margin: 0; font-size: 13px; font-weight: 700; color: #fff;"><?php esc_html_e('Direct Communication', 'nymia'); ?></h4>
                    <p style="margin: 0; font-size: 12px; color: rgba(255,255,255,0.6);"><?php esc_html_e('Chat & custom offers', 'nymia'); ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- ======================================== -->
    <!-- 2. FEATURED SERVICES & GIGS SHOWCASE -->
    <!-- ======================================== -->
    <div style="margin-bottom: 36px;">
        <?php get_template_part('template-parts/dashboard-services-row'); ?>
    </div>

    <!-- ======================================== -->
    <!-- 3. VERIFIED CLIENT REVIEWS & PROOFS CAROUSEL -->
    <!-- ======================================== -->
    <?php get_template_part('template-parts/reviews-carousel'); ?>

    <!-- ======================================== -->
    <!-- 4. BROWSE POPULAR CATEGORIES -->
    <!-- ======================================== -->
    <section class="nymia-section" style="margin-bottom: 48px;">
        <div style="text-align: center; margin-bottom: 28px;">
            <h2 style="font-size: 24px; font-weight: 800; color: #fff; margin: 0 0 8px 0;"><?php esc_html_e('Browse by Professional Category', 'nymia'); ?></h2>
            <p style="color: rgba(255,255,255,0.65); font-size: 15px; margin: 0;"><?php esc_html_e('Connect directly with vetted specialists in your industry', 'nymia'); ?></p>
        </div>

        <div class="nymia-landing-cat-grid">
            <?php
            $landing_categories = array(
                array('name' => 'WordPress & WooCommerce', 'icon' => 'globe', 'count' => '40+ Gigs', 'link' => add_query_arg('vertical', 'WordPress', $services_url)),
                array('name' => 'Speed & Core Web Vitals', 'icon' => 'zap', 'count' => '25+ Gigs', 'link' => add_query_arg('vertical', 'Speed Optimization', $services_url)),
                array('name' => 'Web & Frontend Development', 'icon' => 'code', 'count' => '50+ Gigs', 'link' => add_query_arg('vertical', 'Website Development', $services_url)),
                array('name' => 'UI/UX & Figma Redesign', 'icon' => 'layout', 'count' => '30+ Gigs', 'link' => add_query_arg('vertical', 'UI/UX Design', $services_url)),
                array('name' => 'Shopify & eCommerce', 'icon' => 'shopping-cart', 'count' => '20+ Gigs', 'link' => add_query_arg('vertical', 'Shopify', $services_url)),
            );
            foreach ($landing_categories as $cat):
            ?>
            <a href="<?php echo esc_url($cat['link']); ?>" class="nymia-landing-cat-card" style="background: #181818; border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; padding: 22px 18px; text-decoration: none; color: #fff; transition: all 0.25s ease; display: flex; flex-direction: column; gap: 10px;" onmouseover="this.style.borderColor='rgba(255,87,34,0.5)'; this.style.transform='translateY(-3px)'; this.style.boxShadow='0 8px 24px rgba(255,87,34,0.12)';" onmouseout="this.style.borderColor='rgba(255,255,255,0.08)'; this.style.transform='translateY(0)'; this.style.boxShadow='none';">
                <div style="width: 42px; height: 42px; border-radius: 10px; background: rgba(255,87,34,0.12); display: flex; align-items: center; justify-content: center; color: #FF5722;">
                    <?php if ($cat['icon'] === 'zap'): ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 20px; height: 20px;"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                    <?php elseif ($cat['icon'] === 'code'): ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 20px; height: 20px;"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>
                    <?php elseif ($cat['icon'] === 'layout'): ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 20px; height: 20px;"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="3" y1="9" x2="21" y2="9"></line><line x1="9" y1="21" x2="9" y2="9"></line></svg>
                    <?php elseif ($cat['icon'] === 'shopping-cart'): ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 20px; height: 20px;"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                    <?php else: ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 20px; height: 20px;"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
                    <?php endif; ?>
                </div>
                <h3 style="font-size: 15px; font-weight: 700; margin: 0; color: #fff;"><?php echo esc_html($cat['name']); ?></h3>
                <span style="font-size: 12px; color: #FF7043; font-weight: 600;"><?php echo esc_html($cat['count']); ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ======================================== -->
    <!-- 5. HOW IT WORKS (Marketplace Workflow) -->
    <!-- ======================================== -->
    <section class="nymia-section" style="background: #141414; border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 40px 30px; margin-bottom: 48px;">
        <div style="text-align: center; max-width: 650px; margin: 0 auto 36px auto;">
            <span style="color: #FF5722; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px;"><?php esc_html_e('Simple & Transparent', 'nymia'); ?></span>
            <h2 style="font-size: 26px; font-weight: 800; color: #fff; margin: 6px 0 10px 0;"><?php esc_html_e('How The Aanur Marketplace Works', 'nymia'); ?></h2>
            <p style="color: rgba(255,255,255,0.7); font-size: 14px; margin: 0;"><?php esc_html_e('From discovery to final delivery, work with verified professionals with complete peace of mind.', 'nymia'); ?></p>
        </div>

        <div class="nymia-how-grid">
            <div style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); border-radius: 12px; padding: 24px; position: relative;">
                <div style="width: 32px; height: 32px; border-radius: 50%; background: #FF5722; color: #fff; font-weight: 800; font-size: 14px; display: flex; align-items: center; justify-content: center; margin-bottom: 16px;">1</div>
                <h3 style="font-size: 17px; font-weight: 700; color: #fff; margin: 0 0 8px 0;"><?php esc_html_e('Discover & Compare Gigs', 'nymia'); ?></h3>
                <p style="color: rgba(255,255,255,0.65); font-size: 14px; line-height: 1.5; margin: 0;">
                    <?php esc_html_e('Explore transparent 3-tier pricing (Basic, Standard, Premium) with clear delivery days and revision rounds.', 'nymia'); ?>
                </p>
            </div>

            <div style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); border-radius: 12px; padding: 24px; position: relative;">
                <div style="width: 32px; height: 32px; border-radius: 50%; background: #FF5722; color: #fff; font-weight: 800; font-size: 14px; display: flex; align-items: center; justify-content: center; margin-bottom: 16px;">2</div>
                <h3 style="font-size: 17px; font-weight: 700; color: #fff; margin: 0 0 8px 0;"><?php esc_html_e('Secure Escrow Checkout', 'nymia'); ?></h3>
                <p style="color: rgba(255,255,255,0.65); font-size: 14px; line-height: 1.5; margin: 0;">
                    <?php esc_html_e('Order directly or receive a tailored custom proposal. Your funds are held safely until work is completed.', 'nymia'); ?>
                </p>
            </div>

            <div style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); border-radius: 12px; padding: 24px; position: relative;">
                <div style="width: 32px; height: 32px; border-radius: 50%; background: #FF5722; color: #fff; font-weight: 800; font-size: 14px; display: flex; align-items: center; justify-content: center; margin-bottom: 16px;">3</div>
                <h3 style="font-size: 17px; font-weight: 700; color: #fff; margin: 0 0 8px 0;"><?php esc_html_e('Deliver, Revise & Approve', 'nymia'); ?></h3>
                <p style="color: rgba(255,255,255,0.65); font-size: 14px; line-height: 1.5; margin: 0;">
                    <?php esc_html_e('Review deliverables directly in your portal, request quick revisions, and release payment only when 100% satisfied.', 'nymia'); ?>
                </p>
            </div>
        </div>
    </section>

    <!-- ======================================== -->
    <!-- 5. BOTTOM CALL TO ACTION BANNER -->
    <!-- ======================================== -->
    <section style="background: linear-gradient(135deg, rgba(255, 87, 34, 0.22) 0%, rgba(30, 30, 30, 0.9) 100%); border: 1px solid rgba(255, 87, 34, 0.35); border-radius: 16px; padding: 44px 32px; text-align: center; box-shadow: 0 12px 36px rgba(0,0,0,0.3);">
        <h2 style="font-size: clamp(22px, 3.2vw, 32px); font-weight: 800; color: #fff; margin: 0 0 12px 0;">
            <?php esc_html_e('Ready to Start Your Next Project?', 'nymia'); ?>
        </h2>
        <p style="color: rgba(255,255,255,0.8); font-size: 16px; margin: 0 auto 26px auto; max-width: 600px;">
            <?php esc_html_e('Join thousands of clients and talented creators collaborating on Aanur Marketplace today.', 'nymia'); ?>
        </p>
        <div style="display: flex; gap: 14px; justify-content: center; flex-wrap: wrap;">
            <a href="<?php echo esc_url($services_url); ?>" class="nymia-btn-gradient" style="text-decoration: none; padding: 13px 28px; border-radius: 8px; font-weight: 700; font-size: 15px; color: #fff; display: inline-block;">
                <?php esc_html_e('Browse All Gigs', 'nymia'); ?>
            </a>
            <a href="<?php echo esc_url($login_url); ?>" style="text-decoration: none; padding: 13px 28px; border-radius: 8px; font-weight: 700; font-size: 15px; color: #fff; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.22); display: inline-block;">
                <?php esc_html_e('Sign In / Register', 'nymia'); ?>
            </a>
        </div>
    </section>

</div>
