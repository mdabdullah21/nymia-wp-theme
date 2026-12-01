<?php
/**
 * ========================================
 * NYMIA THEME - RIGHT SIDEBAR TEMPLATE (Top Sellers)
 * ========================================
 * Displays vetted Top Sellers & Creators for users to browse and follow.
 * Shows high-converting seller cards with verified ratings, seller badges,
 * and direct links to their service offerings.
 * 
 * @package Nymia
 * @version 4.2.3
 */

// GET: Dashboard data including suggestions / top sellers
$dashboard_data = nymia_get_dashboard_data();
$current_user = wp_get_current_user();
$current_user_id = $current_user ? $current_user->ID : 0;
?>

<style>
.nymia-top-seller-card {
    display: flex !important;
    flex-direction: column !important;
    background: #14141a !important;
    border: 1px solid rgba(255, 255, 255, 0.08) !important;
    border-radius: 14px !important;
    overflow: hidden !important;
    text-decoration: none !important;
    margin-bottom: 14px !important;
    position: relative !important;
    box-sizing: border-box !important;
    transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease !important;
}
.nymia-top-seller-card:hover {
    transform: translateY(-3px) !important;
    border-color: rgba(255, 87, 34, 0.45) !important;
    box-shadow: 0 10px 24px rgba(0, 0, 0, 0.5) !important;
}
.nymia-seller-cover-wrap {
    height: 75px !important;
    position: relative !important;
    overflow: hidden !important;
    background: linear-gradient(135deg, #1f1d2b 0%, #16151f 100%) !important;
}
.nymia-seller-cover-img {
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
    display: block !important;
    transition: transform 0.3s ease !important;
}
.nymia-top-seller-card:hover .nymia-seller-cover-img {
    transform: scale(1.05) !important;
}
.nymia-seller-cover-overlay {
    position: absolute !important;
    inset: 0 !important;
    background: linear-gradient(180deg, rgba(0,0,0,0.15) 0%, rgba(20,20,26,0.9) 100%) !important;
}
.nymia-seller-badge-tag {
    position: absolute !important;
    top: 8px !important;
    right: 8px !important;
    background: rgba(0, 0, 0, 0.8) !important;
    backdrop-filter: blur(4px) !important;
    font-size: 11px !important;
    padding: 2px 8px !important;
    border-radius: 6px !important;
    color: #FF8A65 !important;
    font-weight: 700 !important;
    border: 1px solid rgba(255, 87, 34, 0.4) !important;
    letter-spacing: 0.3px !important;
    z-index: 2 !important;
}
.nymia-seller-body {
    position: relative !important;
    padding: 0 14px 14px 14px !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 10px !important;
    background: #14141a !important;
}
.nymia-seller-header-row {
    display: flex !important;
    align-items: flex-end !important;
    gap: 12px !important;
    margin-top: -22px !important;
    position: relative !important;
    z-index: 3 !important;
}
.nymia-seller-avatar-img {
    width: 44px !important;
    height: 44px !important;
    border-radius: 50% !important;
    object-fit: cover !important;
    border: 2.5px solid #FF5722 !important;
    background: #111 !important;
    flex-shrink: 0 !important;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.6) !important;
}
.nymia-seller-identity {
    flex: 1 !important;
    min-width: 0 !important;
    padding-bottom: 2px !important;
}
.nymia-seller-name {
    margin: 0 !important;
    font-size: 14px !important;
    font-weight: 700 !important;
    color: #ffffff !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    line-height: 1.3 !important;
}
.nymia-seller-user-meta {
    margin: 2px 0 0 0 !important;
    font-size: 11.5px !important;
    color: rgba(255, 255, 255, 0.55) !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}
.nymia-seller-footer-row {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    padding-top: 8px !important;
    border-top: 1px solid rgba(255, 255, 255, 0.05) !important;
    gap: 6px !important;
    flex-wrap: nowrap !important;
}
.nymia-seller-metrics {
    display: flex !important;
    align-items: center !important;
    gap: 4px !important;
    font-size: 11px !important;
    flex-wrap: nowrap !important;
    min-width: 0 !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    white-space: nowrap !important;
}
.nymia-seller-rating {
    color: #f59e0b !important;
    font-weight: 700 !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 2px !important;
    font-size: 11px !important;
}
.nymia-seller-price {
    color: #10b981 !important;
    font-weight: 700 !important;
    font-size: 11px !important;
    white-space: nowrap !important;
}
.nymia-seller-btn-link {
    background: rgba(255, 87, 34, 0.12) !important;
    border: 1px solid rgba(255, 87, 34, 0.3) !important;
    color: #FF8A65 !important;
    font-size: 11px !important;
    font-weight: 700 !important;
    padding: 4px 10px !important;
    border-radius: 6px !important;
    white-space: nowrap !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 3px !important;
    flex-shrink: 0 !important;
    transition: all 0.2s ease !important;
}
.nymia-top-seller-card:hover .nymia-seller-btn-link {
    background: #FF5722 !important;
    border-color: #FF5722 !important;
    color: #ffffff !important;
}
.nymia-suggestions-list {
    padding-bottom: 80px !important;
}
</style>

<!-- ======================================== -->
<!-- RIGHT SIDEBAR - TOP SELLERS & CREATORS -->
<!-- ======================================== -->
<aside class="nymia-sidebar-right">
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
        <h3 style="margin: 0; font-size: 17px; font-weight: 700; color: #fff;"><?php esc_html_e('Top Services', 'nymia'); ?></h3>
        <span style="font-size: 11px; font-weight: 700; color: #FF7043; background: rgba(255,87,34,0.15); border: 1px solid rgba(255,87,34,0.3); padding: 2px 8px; border-radius: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Vetted</span>
    </div>
    
    <?php if (empty($dashboard_data['suggestions'])): ?>
        <p style="color: rgba(255, 255, 255, 0.6); text-align: center; padding: 20px; font-size: 0.875rem;">
            <?php esc_html_e('No featured services available at this time.', 'nymia'); ?>
        </p>
    <?php else: ?>
        <div class="nymia-suggestions-list">
        <?php foreach ($dashboard_data['suggestions'] as $suggestion): 
            $target_url = !empty($suggestion['link']) ? $suggestion['link'] : ($suggestion['id'] > 0 ? nymia_get_user_profile_url($suggestion['id']) : home_url('/services/'));
            $is_real_user = ($suggestion['id'] > 0);
            $is_following = ($is_real_user && $current_user_id) ? nymia_is_following($current_user_id, $suggestion['id']) : false;
            $follow_status = $is_following ? 'Following' : 'Follow';
            $follow_class = $is_following ? 'following' : '';
            $cover_img = !empty($suggestion['image']) ? $suggestion['image'] : '';
            $cover_grad = !empty($suggestion['gradient']) ? $suggestion['gradient'] : 'linear-gradient(135deg, #1f1d2b 0%, #16151f 100%)';
            $local_avatar_fallback = get_template_directory_uri() . '/assets/images/nymia-logo.jpg';
        ?>
        <a href="<?php echo esc_url($target_url); ?>" class="nymia-top-seller-card">
            <!-- Top Cover Photo Banner / Brand Gradient -->
            <div class="nymia-seller-cover-wrap" style="background: <?php echo esc_attr($cover_grad); ?> !important;">
                <?php if (!empty($cover_img)): ?>
                    <img src="<?php echo esc_url($cover_img); ?>" 
                         alt="<?php echo esc_attr($suggestion['name']); ?>" 
                         class="nymia-seller-cover-img"
                         width="300" height="75"
                         loading="lazy"
                         onerror="this.style.display='none';" />
                <?php endif; ?>
                <div class="nymia-seller-cover-overlay"></div>
                <?php if (!empty($suggestion['badge'])): ?>
                    <span class="nymia-seller-badge-tag">
                        <?php echo esc_html($suggestion['badge']); ?>
                    </span>
                <?php endif; ?>
            </div>
            
            <!-- Card Body (Clean Vertical Flow - No Overlapping) -->
            <div class="nymia-seller-body">
                <!-- Avatar & Identity Row -->
                <div class="nymia-seller-header-row">
                    <img src="<?php echo esc_url($suggestion['avatar'] ?: $local_avatar_fallback); ?>" 
                         alt="<?php echo esc_attr($suggestion['name']); ?>" 
                         class="nymia-seller-avatar-img"
                         width="44" height="44"
                         loading="lazy"
                         onerror="this.onerror=null; this.src='<?php echo esc_url($local_avatar_fallback); ?>';" />
                    <div class="nymia-seller-identity">
                        <h4 class="nymia-seller-name"><?php echo esc_html($suggestion['name']); ?></h4>
                        <p class="nymia-seller-user-meta"><?php echo esc_html($suggestion['username']); ?></p>
                    </div>
                </div>
                
                <!-- Ratings, Starting Price & CTA Button Row -->
                <div class="nymia-seller-footer-row">
                    <div class="nymia-seller-metrics">
                        <?php if (!empty($suggestion['rating'])): ?>
                            <span class="nymia-seller-rating">
                                <span>★</span> <span><?php echo esc_html($suggestion['rating']); ?></span>
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($suggestion['starting_price'])): ?>
                            <span style="color: rgba(255,255,255,0.3); margin: 0 2px;">•</span>
                            <span class="nymia-seller-price">From <?php echo esc_html($suggestion['starting_price']); ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <?php if ($is_real_user && $current_user_id): ?>
                            <button class="nymia-seller-btn-link <?php echo esc_attr($follow_class); ?>" 
                                    data-user-id="<?php echo esc_attr($suggestion['id']); ?>" 
                                    onclick="event.preventDefault(); event.stopPropagation(); nymiaToggleFollow(this, <?php echo esc_attr($suggestion['id']); ?>); return false;">
                                <?php echo esc_html($follow_status); ?>
                            </button>
                        <?php else: ?>
                            <span class="nymia-seller-btn-link">
                                <?php esc_html_e('View Gigs', 'nymia'); ?> &rarr;
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</aside>
