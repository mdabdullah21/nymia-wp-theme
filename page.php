<?php
/**
 * Template for displaying pages
 */

get_header(); ?>

<div class="nymia-container">
    <?php get_sidebar(); ?>
    
    <div class="nymia-main">
        <?php get_template_part('template-parts/header'); ?>
        
        <div class="nymia-content-wrapper">
            <div class="nymia-content">
                <?php
                while (have_posts()) :
                    the_post();
                    global $post;
                    $is_dash_page = is_page('dashboard') || is_front_page() || is_home() || (isset($post) && (in_array($post->post_name, array('dashboard', 'home', 'frontpage')) || stripos($post->post_title, 'dashboard') !== false));
                    if ($is_dash_page) {
                        if (is_user_logged_in()) {
                            get_template_part('template-parts/dashboard');
                        } else {
                            get_template_part('template-parts/landing-marketplace');
                        }
                    } else {
                        get_template_part('template-parts/content', 'page');
                    }
                endwhile;
                ?>
            </div>
            
            <?php get_template_part('template-parts/sidebar-right'); ?>
        </div>
    </div>
</div>

<?php get_footer(); ?>
