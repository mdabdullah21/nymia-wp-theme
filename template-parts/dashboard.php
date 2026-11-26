<?php
/**
 * ========================================
 * NYMIA THEME - DASHBOARD TEMPLATE (Logged-in)
 * ========================================
 * Clean modern marketplace & user activity dashboard:
 * - Success notifications
 * - 1st Row: Featured Services & Gigs showcase (with 3-tier package modal)
 * - Navigation filter pills (All, Services, E-Books)
 * - E-Books catalog section
 * - Recent platform posts & updates
 * 
 * @package Nymia
 * @version 4.0.3
 */

// GET: Dashboard data and filter options
$dashboard_data = nymia_get_dashboard_data();
$filter_buttons = array('All', 'Services', 'E-Books');
?>

<!-- ======================================== -->
<!-- DASHBOARD CONTAINER -->
<!-- ======================================== -->
<div class="nymia-dashboard">
    <!-- ======================================== -->
    <!-- SUCCESS NOTIFICATIONS -->
    <!-- ======================================== -->
    <?php get_template_part('template-parts/notification-success'); ?>
    
    <!-- ======================================== -->
    <!-- DASHBOARD TITLE & INTRO OVERVIEW -->
    <!-- ======================================== -->
    <header class="entry-header" style="margin-bottom: 8px;">
        <h1 class="entry-title" style="font-size: 26px; font-weight: 800; color: #ffffff; margin: 0 0 6px 0;"><?php esc_html_e('Dashboard', 'nymia'); ?></h1>
    </header>
    <div class="entry-content" style="color: rgba(255, 255, 255, 0.7); margin-bottom: 22px; font-size: 15px;">
        <p style="margin: 0;"><?php esc_html_e('Welcome to your Aanur Dashboard. Manage your orders, browse creative services, and collaborate.', 'nymia'); ?></p>
    </div>

    <!-- ======================================== -->
    <!-- 1ST ROW: FEATURED SERVICES & GIGS -->
    <!-- ======================================== -->
    <?php get_template_part('template-parts/dashboard-services-row'); ?>

    <!-- ======================================== -->
    <!-- 2ND ROW: VERIFIED CLIENT REVIEWS CAROUSEL -->
    <!-- ======================================== -->
    <?php get_template_part('template-parts/reviews-carousel'); ?>
    
    <!-- ======================================== -->
    <!-- FILTER PILLS -->
    <!-- ======================================== -->
    <div class="nymia-filters" style="margin-top: 24px; margin-bottom: 20px;">
        <?php foreach ($filter_buttons as $filter): ?>
            <?php if ($filter === 'Services') : ?>
                <?php 
                $services_page = get_page_by_path('services');
                $services_link = $services_page ? get_permalink($services_page) : site_url('/services/');
                ?>
                <a class="nymia-filter-btn" href="<?php echo esc_url($services_link); ?>">
                    <?php echo esc_html($filter); ?>
                </a>
            <?php elseif ($filter === 'E-Books') : ?>
                <?php 
                $ebook_page = get_page_by_path('ebook');
                $ebook_link = $ebook_page ? get_permalink($ebook_page) : site_url('/ebook/');
                ?>
                <a class="nymia-filter-btn" href="<?php echo esc_url($ebook_link); ?>">
                    <?php echo esc_html($filter); ?>
                </a>
            <?php else: ?>
                <button class="nymia-filter-btn active" data-filter="all">
                    <?php echo esc_html($filter); ?>
                </button>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <!-- ======================================== -->
    <!-- E-BOOKS SECTION -->
    <!-- ======================================== -->
    <section class="nymia-section" data-category="e-books">
        <div class="nymia-section-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h3 style="margin:0; font-size:20px; font-weight:700; color:#fff;"><?php esc_html_e('Published E-Books & Guides', 'nymia'); ?></h3>
            <a href="<?php echo esc_url(home_url('/ebook/')); ?>" style="color:#FF5722; font-size:14px; text-decoration:none; font-weight:600;"><?php esc_html_e('View All &rarr;', 'nymia'); ?></a>
        </div>
        <div class="nymia-grid nymia-grid-3">
            <?php if (!empty($dashboard_data['audio_books'])): ?>
            <?php foreach (array_slice($dashboard_data['audio_books'], 0, 6) as $content): 
                $ebook_id = isset($content['id']) ? intval($content['id']) : 0;
                $ebook_url = '';
                if ($ebook_id > 0) {
                    $single_ebook_page = get_page_by_path('single-ebook');
                    $ebook_url = $single_ebook_page ? get_permalink($single_ebook_page) : home_url('/single-ebook/');
                    $ebook_url = add_query_arg('ebook', $ebook_id, $ebook_url);
                } elseif (!empty($content['ebook_url'])) {
                    $ebook_url = $content['ebook_url'];
                }
                ?>
                <?php if (!empty($ebook_url)): ?>
                    <a href="<?php echo esc_url($ebook_url); ?>" class="nymia-content-card" style="text-decoration: none; display: block; cursor: pointer;">
                <?php else: ?>
                    <div class="nymia-content-card">
                <?php endif; ?>
                    <div class="nymia-card-image aspect-video">
                        <img src="<?php echo esc_url($content['image']); ?>" alt="<?php echo esc_attr($content['name']); ?>" />
                        <?php if (isset($content['badge'])): ?>
                            <span class="nymia-card-badge <?php echo esc_attr(strtolower(str_replace(' ', '-', $content['badge']))); ?>">
                                <?php echo esc_html($content['badge']); ?>
                            </span>
                        <?php endif; ?>
                        <div class="nymia-card-overlay"></div>
                    </div>
                    
                    <div class="nymia-card-info">
                        <img src="<?php echo esc_url($content['avatar']); ?>" alt="<?php echo esc_attr($content['name']); ?>" class="nymia-avatar" />
                        <div>
                            <h4><?php echo esc_html($content['name']); ?></h4>
                            <p><?php echo esc_html($content['username']); ?></p>
                        </div>
                    </div>
                <?php if (!empty($ebook_url)): ?>
                    </a>
                <?php else: ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php else: ?>
                <p style="color: #9CA3AF; text-align: center; padding: 40px 20px; grid-column: 1/-1;"><?php esc_html_e('No ebooks available yet.', 'nymia'); ?></p>
            <?php endif; ?>
        </div>
    </section>
    
    <!-- ======================================== -->
    <!-- RECENT POSTS SECTION -->
    <!-- ======================================== -->
    <?php 
    $recent_posts = function_exists('nymia_get_recent_social_posts') ? nymia_get_recent_social_posts(6) : array();
    if (!empty($recent_posts)): 
    ?>
    <section class="nymia-section" data-category="posts" style="margin-top: 32px;">
        <div class="nymia-section-header" style="margin-bottom:16px;">
            <h3 style="margin:0; font-size:20px; font-weight:700; color:#fff;"><?php esc_html_e('Recent Platform Updates', 'nymia'); ?></h3>
        </div>
        <div class="nymia-grid nymia-grid-3">
            <?php foreach ($recent_posts as $post): 
                $single_post_page = get_page_by_path('single-post');
                $post_link = $single_post_page ? get_permalink($single_post_page) : home_url('/single-post/');
                $post_link = add_query_arg('post_id', $post['id'], $post_link);
            ?>
                <a href="<?php echo esc_url($post_link); ?>" class="nymia-content-card nymia-post-card" style="text-decoration: none; display: block; cursor: pointer;">
                    <div class="nymia-card-image aspect-video">
                        <?php if (!empty($post['image'])): ?>
                            <img src="<?php echo esc_url($post['image']); ?>" alt="<?php echo esc_attr($post['title']); ?>" />
                        <?php else: ?>
                            <div style="background: linear-gradient(135deg, #FF5722 0%, #FF8A65 100%); height: 100%; display: flex; align-items: center; justify-content: center;">
                                <svg viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 44px; height: 44px;">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                </svg>
                            </div>
                        <?php endif; ?>
                        <span class="nymia-card-badge post"><?php esc_html_e('Update', 'nymia'); ?></span>
                        <div class="nymia-card-overlay"></div>
                    </div>
                    
                    <div class="nymia-card-info">
                        <img src="<?php echo esc_url($post['avatar']); ?>" alt="<?php echo esc_attr($post['author_name']); ?>" class="nymia-avatar" />
                        <div>
                            <h4><?php echo esc_html($post['title']); ?></h4>
                            <p><?php echo esc_html($post['author_username']); ?></p>
                        </div>
                    </div>
                    
                    <div class="nymia-post-card-excerpt">
                        <p><?php echo esc_html(wp_trim_words(strip_tags($post['excerpt']), 15, '...')); ?></p>
                        <span class="nymia-post-time"><?php echo esc_html($post['time_ago']); ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</div>
