<?php
/**
 * Template Name: Help Center & FAQ
 * Description: Dedicated Help Center and interactive FAQ knowledge base for Aanur Marketplace.
 *
 * @package Nymia
 */

get_header(); ?>

<div class="nymia-container">
    <?php get_sidebar(); ?>

    <div class="nymia-main">
        <?php get_template_part('template-parts/header'); ?>

        <div class="nymia-content-wrapper">
            <div class="nymia-content">

                <div class="nymia-help-wrap" style="max-width: 960px; margin: 0 auto; padding-bottom: 60px; color: #fff;">
                    <!-- Hero Banner -->
                    <div style="text-align: center; padding: 40px 20px 32px 20px; background: linear-gradient(135deg, rgba(255, 122, 0, 0.14) 0%, rgba(20, 20, 24, 0.95) 100%); border: 1px solid rgba(255, 122, 0, 0.25); border-radius: 16px; margin-bottom: 36px; box-shadow: 0 16px 40px rgba(0,0,0,0.35);">
                        <span style="display: inline-block; background: rgba(255, 122, 0, 0.15); border: 1px solid rgba(255, 122, 0, 0.35); padding: 4px 14px; border-radius: 20px; font-size: 12px; font-weight: 700; color: #ff7a00; text-transform: uppercase; margin-bottom: 12px;">
                            ✦ <?php esc_html_e('Aanur Support Center', 'nymia'); ?>
                        </span>
                        <h1 style="font-size: clamp(26px, 4vw, 38px); font-weight: 800; margin: 0 0 12px 0; color: #fff;">
                            <?php esc_html_e('How Can We Help You Today?', 'nymia'); ?>
                        </h1>
                        <p style="font-size: 15px; color: rgba(255, 255, 255, 0.7); max-width: 600px; margin: 0 auto 24px auto;">
                            <?php esc_html_e('Find answers to common questions regarding escrow buyer protection, ordering gigs, revisions, and account security.', 'nymia'); ?>
                        </p>

                        <!-- Live FAQ Search -->
                        <div style="max-width: 520px; margin: 0 auto; position: relative;">
                            <input type="text" id="faqSearchInput" placeholder="<?php esc_attr_e('Search topics (e.g. escrow, refund, revisions)...', 'nymia'); ?>" style="width: 100%; background: #121216; border: 1px solid rgba(255,255,255,0.18); border-radius: 10px; padding: 14px 20px 14px 44px; color: #fff; font-size: 14px; outline: none; box-sizing: border-box;" />
                            <svg viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.4)" stroke-width="2" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); width: 18px; height: 18px;">
                                <circle cx="11" cy="11" r="8"></circle>
                                <path d="m21 21-4.35-4.35"></path>
                            </svg>
                        </div>
                    </div>

                    <!-- FAQ Sections -->
                    <div id="faqSectionList">
                        <!-- Category: Escrow & Ordering -->
                        <div class="faq-category-block" style="margin-bottom: 32px;">
                            <h2 style="font-size: 20px; font-weight: 800; color: #fff; margin: 0 0 16px 0; display: flex; align-items: center; gap: 8px;">
                                <span style="color: #ff7a00;">🛡️</span> <?php esc_html_e('Escrow & Buyer Protection', 'nymia'); ?>
                            </h2>

                            <div class="faq-accordion-group">
                                <div class="faq-box" style="background: #15151c; border: 1px solid rgba(255,255,255,0.08); border-radius: 10px; margin-bottom: 10px; overflow: hidden;">
                                    <button type="button" class="faq-btn" onclick="this.parentElement.classList.toggle('active')" style="width: 100%; background: transparent; border: none; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; color: #fff; font-weight: 700; font-size: 15px; cursor: pointer; text-align: left;">
                                        <span><?php esc_html_e('How does 100% Escrow Protection work?', 'nymia'); ?></span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 18px; height: 18px;"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                    </button>
                                    <div class="faq-answer" style="padding: 0 20px 16px 20px; font-size: 14px; color: rgba(255,255,255,0.75); line-height: 1.6; display: none;">
                                        <?php esc_html_e('When you place an order on Aanur, your payment is held securely in our dedicated escrow account. The specialist begins work immediately, but funds are only released after you inspect and approve the final delivery.', 'nymia'); ?>
                                    </div>
                                </div>

                                <div class="faq-box" style="background: #15151c; border: 1px solid rgba(255,255,255,0.08); border-radius: 10px; margin-bottom: 10px; overflow: hidden;">
                                    <button type="button" class="faq-btn" onclick="this.parentElement.classList.toggle('active')" style="width: 100%; background: transparent; border: none; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; color: #fff; font-weight: 700; font-size: 15px; cursor: pointer; text-align: left;">
                                        <span><?php esc_html_e('Can I request revisions if I am not satisfied?', 'nymia'); ?></span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 18px; height: 18px;"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                    </button>
                                    <div class="faq-answer" style="padding: 0 20px 16px 20px; font-size: 14px; color: rgba(255,255,255,0.75); line-height: 1.6; display: none;">
                                        <?php esc_html_e('Yes! Every gig includes defined revision rounds (Basic: 2 rounds, Standard: 4 rounds, Premium: 6 rounds or unlimited). You can request changes directly through your workspace before accepting the deliverable.', 'nymia'); ?>
                                    </div>
                                </div>

                                <div class="faq-box" style="background: #15151c; border: 1px solid rgba(255,255,255,0.08); border-radius: 10px; margin-bottom: 10px; overflow: hidden;">
                                    <button type="button" class="faq-btn" onclick="this.parentElement.classList.toggle('active')" style="width: 100%; background: transparent; border: none; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; color: #fff; font-weight: 700; font-size: 15px; cursor: pointer; text-align: left;">
                                        <span><?php esc_html_e('What happens if the specialist does not deliver on time?', 'nymia'); ?></span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 18px; height: 18px;"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                    </button>
                                    <div class="faq-answer" style="padding: 0 20px 16px 20px; font-size: 14px; color: rgba(255,255,255,0.75); line-height: 1.6; display: none;">
                                        <?php esc_html_e('All orders come with guaranteed turnaround windows. If an order passes its deadline without mutual extension, you have the option to cancel the order and receive a 100% full refund.', 'nymia'); ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Category: Services & Custom Offers -->
                        <div class="faq-category-block" style="margin-bottom: 32px;">
                            <h2 style="font-size: 20px; font-weight: 800; color: #fff; margin: 0 0 16px 0; display: flex; align-items: center; gap: 8px;">
                                <span style="color: #ff7a00;">💼</span> <?php esc_html_e('Services & Custom Proposals', 'nymia'); ?>
                            </h2>

                            <div class="faq-accordion-group">
                                <div class="faq-box" style="background: #15151c; border: 1px solid rgba(255,255,255,0.08); border-radius: 10px; margin-bottom: 10px; overflow: hidden;">
                                    <button type="button" class="faq-btn" onclick="this.parentElement.classList.toggle('active')" style="width: 100%; background: transparent; border: none; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; color: #fff; font-weight: 700; font-size: 15px; cursor: pointer; text-align: left;">
                                        <span><?php esc_html_e('Can I get a custom quote tailored to my project?', 'nymia'); ?></span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 18px; height: 18px;"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                    </button>
                                    <div class="faq-answer" style="padding: 0 20px 16px 20px; font-size: 14px; color: rgba(255,255,255,0.75); line-height: 1.6; display: none;">
                                        <?php esc_html_e('Absolutely. If your project requirements differ from our standard 3-tier packages, click "Contact Specialist" to discuss scope. Our team will generate an official Custom Offer with custom pricing and delivery timelines.', 'nymia'); ?>
                                    </div>
                                </div>

                                <div class="faq-box" style="background: #15151c; border: 1px solid rgba(255,255,255,0.08); border-radius: 10px; margin-bottom: 10px; overflow: hidden;">
                                    <button type="button" class="faq-btn" onclick="this.parentElement.classList.toggle('active')" style="width: 100%; background: transparent; border: none; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; color: #fff; font-weight: 700; font-size: 15px; cursor: pointer; text-align: left;">
                                        <span><?php esc_html_e('What payment methods are supported?', 'nymia'); ?></span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 18px; height: 18px;"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                    </button>
                                    <div class="faq-answer" style="padding: 0 20px 16px 20px; font-size: 14px; color: rgba(255,255,255,0.75); line-height: 1.6; display: none;">
                                        <?php esc_html_e('We support all major credit cards, debit cards, Stripe Checkout, and verified digital wallets with 256-bit TLS encryption.', 'nymia'); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Support Banner -->
                    <div style="background: #181820; border: 1px solid rgba(255,255,255,0.1); border-radius: 14px; padding: 28px; text-align: center; margin-top: 40px;">
                        <h3 style="margin: 0 0 8px 0; font-size: 18px; font-weight: 700; color: #fff;"><?php esc_html_e('Didn\'t find what you are looking for?', 'nymia'); ?></h3>
                        <p style="margin: 0 0 18px 0; font-size: 14px; color: rgba(255,255,255,0.7);"><?php esc_html_e('Our dedicated customer support team is available 24/7 to assist with orders and technical inquiries.', 'nymia'); ?></p>
                        <a href="<?php echo esc_url(home_url('/contact/')); ?>" class="nymia-btn-gradient" style="text-decoration: none; padding: 12px 24px; border-radius: 8px; font-weight: 700; font-size: 14px; display: inline-block;">
                            <?php esc_html_e('Contact Support Team', 'nymia'); ?> &rarr;
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<style>
.faq-box.active .faq-answer { display: block !important; }
.faq-box.active svg { transform: rotate(180deg); }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('faqSearchInput');
    const faqBoxes = document.querySelectorAll('.faq-box');

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.trim().toLowerCase();
            faqBoxes.forEach(box => {
                const text = box.textContent.toLowerCase();
                if (!query || text.includes(query)) {
                    box.style.display = 'block';
                    if (query) box.classList.add('active');
                } else {
                    box.style.display = 'none';
                }
            });
        });
    }
});
</script>

<?php get_footer(); ?>
