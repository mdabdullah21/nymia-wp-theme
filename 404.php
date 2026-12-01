<?php
/**
 * 404 Error Page Template
 *
 * Dedicated page for handling 404 Not Found requests.
 * Displays user-friendly guidance, a live search box, and navigation CTAs.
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

                <div class="nymia-404-container" style="max-width: 720px; margin: 60px auto; text-align: center; color: #fff; padding: 48px 32px; background: #14141a; border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 20px; box-shadow: 0 20px 50px rgba(0,0,0,0.5);">
                    <div style="display: inline-block; background: rgba(255, 122, 0, 0.15); border: 1px solid rgba(255, 122, 0, 0.35); padding: 6px 18px; border-radius: 30px; font-size: 13px; font-weight: 800; color: #ff7a00; text-transform: uppercase; margin-bottom: 20px; letter-spacing: 1px;">
                        404 <?php esc_html_e('Error', 'nymia'); ?>
                    </div>

                    <h1 style="font-size: clamp(32px, 5vw, 48px); font-weight: 800; margin: 0 0 16px 0; color: #fff; line-height: 1.15;">
                        <?php esc_html_e('Oops! Page Not Found', 'nymia'); ?>
                    </h1>

                    <p style="font-size: 16px; color: rgba(255, 255, 255, 0.7); line-height: 1.6; margin: 0 auto 32px auto; max-width: 520px;">
                        <?php esc_html_e('The page or service you are looking for may have been moved, renamed, or is temporarily unavailable. Try searching our marketplace catalog below.', 'nymia'); ?>
                    </p>

                    <!-- Search Box -->
                    <form role="search" method="get" action="<?php echo esc_url(home_url('/services/')); ?>" style="max-width: 480px; margin: 0 auto 36px auto; display: flex; gap: 10px; background: #0f0f14; border: 1px solid rgba(255,255,255,0.16); border-radius: 12px; padding: 6px 8px 6px 16px;">
                        <input type="search" name="q" placeholder="<?php esc_attr_e('Search services, gigs, or topics...', 'nymia'); ?>" style="flex: 1; background: transparent; border: none; outline: none; color: #fff; font-size: 14px;" />
                        <button type="submit" class="nymia-btn-gradient" style="border: none; padding: 12px 20px; border-radius: 8px; font-weight: 700; font-size: 14px; color: #fff; cursor: pointer; white-space: nowrap;">
                            <?php esc_html_e('Search', 'nymia'); ?>
                        </button>
                    </form>

                    <!-- Action CTAs -->
                    <div style="display: flex; gap: 14px; justify-content: center; flex-wrap: wrap;">
                        <a href="<?php echo esc_url(home_url('/')); ?>" class="nymia-btn-gradient" style="text-decoration: none; padding: 12px 26px; border-radius: 8px; font-weight: 700; font-size: 14px; color: #fff; display: inline-flex; align-items: center; gap: 8px;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 16px; height: 16px;"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                            <?php esc_html_e('Back to Home', 'nymia'); ?>
                        </a>
                        <a href="<?php echo esc_url(home_url('/services/')); ?>" style="text-decoration: none; padding: 12px 26px; border-radius: 8px; font-weight: 700; font-size: 14px; color: #fff; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.18); display: inline-flex; align-items: center; gap: 8px;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 16px; height: 16px;"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
                            <?php esc_html_e('Browse Services', 'nymia'); ?>
                        </a>
                        <a href="<?php echo esc_url(home_url('/help/')); ?>" style="text-decoration: none; padding: 12px 26px; border-radius: 8px; font-weight: 700; font-size: 14px; color: #fff; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.18); display: inline-flex; align-items: center; gap: 8px;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 16px; height: 16px;"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                            <?php esc_html_e('Help Center', 'nymia'); ?>
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<?php get_footer(); ?>
